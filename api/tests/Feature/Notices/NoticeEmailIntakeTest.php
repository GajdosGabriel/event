<?php

namespace Tests\Feature\Notices;

use App\Enums\CanalEmailStatus;
use App\Enums\ModelStatus;
use App\Jobs\ProcessNoticeEmail;
use App\Models\Canal;
use App\Models\CanalEmail;
use App\Models\Event;
use App\Models\PosterDraft;
use App\Models\User;
use App\Notifications\NoticeEmailReply;
use App\Services\Account\AccountClient;
use App\Services\Account\AccountMessages;
use App\Services\Notices\BulletinAnalyzer;
use App\Services\Notices\BulletinSource;
use App\Services\Notices\NoticeEmailIntake;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NoticeEmailIntakeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        Cache::flush();
        config()->set('services.poster_email.enabled', true);
        config()->set('services.poster_email.inbox', 'kontakt@portal.test');

        $account = Mockery::mock(AccountClient::class);
        $account->shouldReceive('messagingEnabled')->andReturn(true);
        $account->shouldReceive('mailingEnabled')->andReturn(false);
        $this->app->instance(AccountClient::class, $account);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    #[Test]
    public function verified_canal_email_publishes_notices_from_body_and_linked_pdf_and_replies_to_sender(): void
    {
        $canal = $this->verifiedCanal('Zbor CBBA', 'cbba@cbba.test');
        $pdfUrl = 'https://cbba.sk/images/cbba/pdfs/informacne_listy/Informacny_list_2027_01.pdf';

        $source = Mockery::mock(BulletinSource::class);
        $source->shouldReceive('snapshot')
            ->once()
            ->with($pdfUrl)
            ->andReturn(['text' => 'Obsah PDF informačného listu', 'main' => 'Obsah PDF', 'documents' => []]);
        $this->app->instance(BulletinSource::class, $source);

        $analyzer = Mockery::mock(BulletinAnalyzer::class);
        $analyzer->shouldReceive('analyzeText')
            ->once()
            ->with(Mockery::on(fn ($c) => $c->id === $canal->id), Mockery::type('string'), false)
            ->andReturn([
                'title' => 'INFORMÁCIE CBBA',
                'items' => [
                    $this->item('Posedenie pri stole', '2027-01-03', '17:00', 'Cukrová 4'),
                ],
            ]);
        $analyzer->shouldReceive('analyzeText')
            ->once()
            ->with(Mockery::on(fn ($c) => $c->id === $canal->id), 'Obsah PDF informačného listu', true)
            ->andReturn([
                'title' => 'Januárový informačný list',
                'items' => [
                    $this->item('Modlitebné stretnutie', '2027-01-13', '18:00', 'Cukrová 4'),
                ],
            ]);
        $this->app->instance(BulletinAnalyzer::class, $analyzer);

        $body = "Milé sestry a bratia,\n\nInformačný list: {$pdfUrl}\nPosedenie pri stole 3. 1. 2027 o 17:00 na Cukrovej.";

        $handled = app(NoticeEmailIntake::class)->unassigned(
            $this->conversation('conv-notice-1'),
            $this->message('cbba@cbba.test', $body, subject: 'INFORMÁCIE CBBA - január 2027'),
        );

        $this->assertTrue($handled);
        $this->assertSame(0, PosterDraft::count());

        $events = Event::query()->notices()->where('canal_id', $canal->id)->orderBy('start_at')->get();
        $this->assertCount(2, $events);
        $this->assertSame(['Posedenie pri stole', 'Modlitebné stretnutie'], $events->pluck('name')->all());
        $this->assertTrue($events->every(fn (Event $event) => $event->status === ModelStatus::Published));

        Notification::assertSentTo(new AnonymousNotifiable, NoticeEmailReply::class, function (NoticeEmailReply $reply, array $channels, AnonymousNotifiable $to) use ($canal) {
            $mail = $reply->toMail($to);

            return $to->routes['mail'] === 'cbba@cbba.test'
                && $reply->accountConversation() === 'conv-notice-1'
                && $reply->accountRef($to)['type'] === NoticeEmailIntake::ACCOUNT_REF
                && $reply->accountRef($to)['id'] === (string) $canal->id
                && $reply->created === 2
                && $reply->updated === 0
                && str_contains((string) $mail->actionUrl, '/dashboard/canals/'.$canal->id.'/bulletin');
        });
    }

    #[Test]
    public function follow_up_reply_in_notice_email_thread_publishes_updates(): void
    {
        $canal = $this->verifiedCanal('Zbor CBBA', 'cbba@cbba.test');

        $analyzer = Mockery::mock(BulletinAnalyzer::class);
        $analyzer->shouldReceive('analyzeText')
            ->once()
            ->andReturn([
                'title' => 'Oprava termínu',
                'items' => [
                    $this->item('Senecká kaplnka', '2027-01-10', '18:00', 'Betánia Senec'),
                ],
            ]);
        $this->app->instance(BulletinAnalyzer::class, $analyzer);

        Bus::fake();
        app(AccountMessages::class)->handle(
            'message.received',
            $this->conversation('conv-notice-1', ['type' => NoticeEmailIntake::ACCOUNT_REF, 'id' => (string) $canal->id]),
            $this->message('cbba@cbba.test', 'Oprava termínu – Senecká kaplnka bude až 10. 1. 2027 o 18:00.'),
        );
        Bus::assertDispatched(ProcessNoticeEmail::class, fn (ProcessNoticeEmail $job) => $job->canalId === (string) $canal->id);

        $handled = app(NoticeEmailIntake::class)->received(
            $canal,
            $this->conversation('conv-notice-1', ['type' => NoticeEmailIntake::ACCOUNT_REF, 'id' => (string) $canal->id]),
            $this->message('cbba@cbba.test', 'Oprava termínu – Senecká kaplnka bude až 10. 1. 2027 o 18:00.', id: 'msg-2'),
        );

        $this->assertTrue($handled);
        $event = Event::query()->notices()->where('canal_id', $canal->id)->sole();
        $this->assertSame('Senecká kaplnka', $event->name);
        $this->assertSame(ModelStatus::Published, $event->status);
        Notification::assertSentTo(new AnonymousNotifiable, NoticeEmailReply::class);
    }

    #[Test]
    public function unverified_or_pending_canal_email_is_not_auto_published(): void
    {
        $owner = User::factory()->create();
        $canal = Canal::factory()->create();
        $canal->users()->attach($owner->id);

        CanalEmail::query()->create([
            'canal_id' => $canal->id,
            'email' => 'unverified@cbba.test',
            'status' => CanalEmailStatus::Unverified,
            'source' => CanalEmail::SOURCE_MANUAL,
            'is_primary' => true,
        ]);

        CanalEmail::query()->create([
            'canal_id' => $canal->id,
            'email' => 'pending@cbba.test',
            'status' => CanalEmailStatus::Verified,
            'pending_at' => now(),
            'source' => CanalEmail::SOURCE_MANUAL,
            'is_primary' => false,
        ]);

        $intake = app(NoticeEmailIntake::class);
        $body = 'Bohoslužby 10. 1. 2027 o 10:00 na Cukrovej 4 v Bratislave.';

        $this->assertFalse($intake->unassigned($this->conversation('c1'), $this->message('unverified@cbba.test', $body)));
        $this->assertFalse($intake->unassigned($this->conversation('c2'), $this->message('pending@cbba.test', $body, id: 'm2')));
        $this->assertSame(0, Event::query()->notices()->count());
        Notification::assertNothingSent();
    }

    #[Test]
    public function duplicate_message_id_is_idempotent(): void
    {
        $canal = $this->verifiedCanal('Zbor CBBA', 'cbba@cbba.test');

        $analyzer = Mockery::mock(BulletinAnalyzer::class);
        $analyzer->shouldReceive('analyzeText')
            ->once()
            ->andReturn([
                'title' => 'Oznamy',
                'items' => [
                    $this->item('Bohoslužby', '2027-01-03', '10:00'),
                ],
            ]);
        $this->app->instance(BulletinAnalyzer::class, $analyzer);

        $intake = app(NoticeEmailIntake::class);
        $body = 'Nedeľné bohoslužby 3. 1. 2027 o 10:00 na Cukrovej 4.';
        $message = $this->message('cbba@cbba.test', $body, id: 'dup-msg-1');

        $this->assertTrue($intake->unassigned($this->conversation('c1'), $message));
        $this->assertTrue($intake->unassigned($this->conversation('c1'), $message));

        $this->assertSame(1, Event::query()->notices()->where('canal_id', $canal->id)->count());
        Notification::assertSentTimes(NoticeEmailReply::class, 1);
    }

    #[Test]
    public function ambiguous_verified_email_attached_to_two_canals_does_not_auto_publish(): void
    {
        $this->verifiedCanal('Zbor 1', 'shared@cbba.test');
        $this->verifiedCanal('Zbor 2', 'shared@cbba.test');

        $handled = app(NoticeEmailIntake::class)->unassigned(
            $this->conversation('c1'),
            $this->message('shared@cbba.test', 'Bohoslužby 10. 1. 2027 o 10:00 na Cukrovej 4.'),
        );

        $this->assertFalse($handled);
        $this->assertSame(0, Event::query()->notices()->count());
        Notification::assertNothingSent();
    }

    private function verifiedCanal(string $name, string $email): Canal
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $canal = Canal::factory()->create(['name' => $name]);
        $canal->users()->attach($owner->id);

        CanalEmail::query()->create([
            'canal_id' => $canal->id,
            'email' => $email,
            'status' => CanalEmailStatus::Verified,
            'verified_at' => now(),
            'source' => CanalEmail::SOURCE_CONFIRMED,
            'is_primary' => true,
        ]);

        return $canal;
    }

    /** @return array<string, mixed> */
    private function item(string $name, string $date, string $time, ?string $place = null): array
    {
        return [
            'name' => $name,
            'date' => $date,
            'time' => $time,
            'end_date' => null,
            'end_time' => null,
            'note' => null,
            'place' => $place,
            'category' => 'worship',
            'rsvp' => 'optional',
            'existing_id' => null,
            'warnings' => [],
        ];
    }

    /** @return array<string, mixed> */
    private function conversation(string $id, ?array $ref = null): array
    {
        return [
            'id' => $id,
            'ref' => $ref,
            'contact_email' => 'cbba@cbba.test',
            'mailbox' => 'kontakt@portal.test',
            'subject' => 'INFORMÁCIE CBBA - január 2027',
        ];
    }

    /** @return array<string, mixed> */
    private function message(string $from, string $text, string $id = 'msg-1', string $subject = 'INFORMÁCIE CBBA'): array
    {
        return [
            'id' => $id,
            'direction' => 'in',
            'from' => $from,
            'subject' => $subject,
            'text' => $text,
            'reply_text' => $text,
            'html' => '',
            'attachments' => [],
        ];
    }
}
