<?php

namespace Tests\Feature\Canal;

use App\Enums\CanalRole;
use App\Enums\ModelStatus;
use App\Enums\RegistrationSource;
use App\Models\Canal;
use App\Models\EmailSuppression;
use App\Models\Event;
use App\Models\User;
use App\Notifications\CanalEventPublishedOffer;
use App\Services\Canals\CanalMembership;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

/**
 * Zverejnená akcia nespravovaného kanála → technický e-mail na jeho kontakt
 * s ponukou prevzatia (CanalEventOffer), bez ohľadu na overenie adresy.
 */
class CanalEventOfferTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        // EventFactory berie autora z existujúcich používateľov.
        User::factory()->create();
        Notification::fake();
    }

    private function importedCanal(array $attributes = []): Canal
    {
        return Canal::factory()->create([
            'registration_source' => RegistrationSource::IMPORT->value,
            'email' => 'kontakt@farnost.test',
            'email_verified_at' => null,
            ...$attributes,
        ]);
    }

    private function publish(Canal $canal, array $attributes = []): Event
    {
        return Event::factory()->future()->create([
            'canal_id' => $canal->id,
            'status' => ModelStatus::Published->value,
            'published_at' => now(),
            'email' => null,
            ...$attributes,
        ]);
    }

    #[Test]
    public function every_published_event_of_an_unmanaged_canal_mails_its_unverified_contact(): void
    {
        $canal = $this->importedCanal(['created_at' => now()->subMonth()]);

        $this->publish($canal);
        $this->travel(1)->days();
        $this->publish($canal);

        Notification::assertSentOnDemandTimes(CanalEventPublishedOffer::class, 2);
        Notification::assertSentOnDemand(
            CanalEventPublishedOffer::class,
            fn (CanalEventPublishedOffer $n, array $channels, AnonymousNotifiable $to) => $to->routes['mail'] === 'kontakt@farnost.test' && ! $n->isNewCanal(),
        );
    }

    #[Test]
    public function only_the_first_event_of_a_new_canal_counts_as_new(): void
    {
        $canal = $this->importedCanal();

        $first = $this->publish($canal);
        $this->travel(1)->days();
        $this->publish($canal);

        $sent = collect();
        Notification::assertSentOnDemand(CanalEventPublishedOffer::class, function (CanalEventPublishedOffer $n) use ($sent) {
            $sent->push($n->isNewCanal());

            return true;
        });

        $this->assertSame([true, false], $sent->all());
        $this->assertNotNull($first->fresh()->takeover_notified_at);
    }

    #[Test]
    public function canal_gets_at_most_one_mail_a_day(): void
    {
        $canal = $this->importedCanal(['created_at' => now()->subMonth()]);
        $other = $this->importedCanal(['email' => 'iny@kanal.test', 'created_at' => now()->subMonth()]);

        // Import zverejní naraz tri akcie kanála — e-mail len k prvej.
        $first = $this->publish($canal);
        $second = $this->publish($canal);
        $this->publish($canal);
        // Iný kanál ten istý deň strop nezdieľa.
        $this->publish($other);

        Notification::assertSentOnDemandTimes(CanalEventPublishedOffer::class, 2);
        $this->assertNotNull($first->fresh()->takeover_notified_at);
        $this->assertNull($second->fresh()->takeover_notified_at);

        // Na druhý deň ďalšia akcia e-mail znova pošle.
        $this->travel(1)->days();
        $this->publish($canal);

        Notification::assertSentOnDemandTimes(CanalEventPublishedOffer::class, 3);
    }

    #[Test]
    public function republishing_does_not_repeat_the_mail(): void
    {
        $event = $this->publish($this->importedCanal());

        $event->update(['status' => ModelStatus::Draft->value]);
        $event->update(['status' => ModelStatus::Published->value]);

        Notification::assertSentOnDemandTimes(CanalEventPublishedOffer::class, 1);
    }

    #[Test]
    public function draft_published_later_mails_on_publication(): void
    {
        $event = $this->publish($this->importedCanal(), ['status' => ModelStatus::Draft->value, 'published_at' => null]);

        Notification::assertNothingSentTo(new AnonymousNotifiable);

        $event->update(['status' => ModelStatus::Published->value, 'published_at' => now()]);

        Notification::assertSentOnDemandTimes(CanalEventPublishedOffer::class, 1);
    }

    #[Test]
    public function unsubscribe_from_campaigns_does_not_stop_the_technical_mail(): void
    {
        EmailSuppression::add('kontakt@farnost.test', 'unsubscribe', 'account');
        $this->publish($this->importedCanal());

        Notification::assertSentOnDemand(
            CanalEventPublishedOffer::class,
            fn ($n, $c, AnonymousNotifiable $to) => $to->routes['mail'] === 'kontakt@farnost.test',
        );
    }

    #[Test]
    public function bounced_contact_falls_back_to_event_email_or_gets_nothing(): void
    {
        EmailSuppression::add('kontakt@farnost.test', 'bounced');
        $canal = $this->importedCanal();

        $this->publish($canal);
        Notification::assertNotSentTo(new AnonymousNotifiable, CanalEventPublishedOffer::class);

        $this->publish($canal, ['email' => 'akcia@farnost.test']);
        Notification::assertSentOnDemand(
            CanalEventPublishedOffer::class,
            fn ($n, $c, AnonymousNotifiable $to) => $to->routes['mail'] === 'akcia@farnost.test',
        );
    }

    #[Test]
    public function managed_canal_and_past_event_get_nothing(): void
    {
        $claimed = $this->importedCanal(['claimed_at' => now()]);
        $this->publish($claimed);

        $self = $this->importedCanal(['registration_source' => RegistrationSource::SELF->value]);
        $this->publish($self);

        $this->publish($this->importedCanal(), ['start_at' => now()->subDays(3), 'end_at' => now()->subDays(2)]);

        Notification::assertSentOnDemandTimes(CanalEventPublishedOffer::class, 0);
    }

    #[Test]
    public function import_sources_with_many_events_get_nothing(): void
    {
        $this->publish($this->importedCanal(['email' => 'reporter@tkkbs.sk']));
        $this->publish($this->importedCanal(['email' => 'info@vyveska.sk']));
        $this->publish($this->importedCanal(['email' => 'redakcia@www.vyveska.sk']));
        // Z ecav.sk je vylúčená len adresa zdroja — aj bez prepínača v kanáli
        // a aj keď je len záložným kontaktom akcie.
        $this->publish($this->importedCanal(['email' => 'Media@ECAV.sk']));
        $this->publish($this->importedCanal(['email' => null]), ['email' => 'media@ecav.sk']);

        Notification::assertSentOnDemandTimes(CanalEventPublishedOffer::class, 0);

        // Cirkevný zbor na ecav.sk a podobná doména dostanú e-mail normálne.
        $this->publish($this->importedCanal(['email' => 'turany@ecav.sk']));
        $this->publish($this->importedCanal(['email' => 'sekretariat@vdecav.sk']));

        Notification::assertSentOnDemandTimes(CanalEventPublishedOffer::class, 2);
    }

    #[Test]
    public function canal_switched_off_in_admin_gets_nothing(): void
    {
        $this->publish($this->importedCanal(['event_offer_disabled' => true]));

        Notification::assertSentOnDemandTimes(CanalEventPublishedOffer::class, 0);
    }

    #[Test]
    public function contact_already_in_the_team_gets_nothing(): void
    {
        $canal = $this->importedCanal();
        $member = User::factory()->create(['email' => 'kontakt@farnost.test']);
        app(CanalMembership::class)->attach($canal, $member, CanalRole::Editor);

        $this->publish($canal);

        Notification::assertSentOnDemandTimes(CanalEventPublishedOffer::class, 0);
    }

    #[Test]
    public function mail_offers_takeover_without_unsubscribe(): void
    {
        $canal = $this->importedCanal(['name' => 'Farnosť Lamač']);
        $this->publish($canal, ['name' => 'Adventný koncert']);

        Notification::assertSentOnDemand(CanalEventPublishedOffer::class, function (CanalEventPublishedOffer $n, $c, $to) {
            $mail = $n->toMail($to);
            $text = implode("\n", [...$mail->introLines, ...$mail->outroLines]);

            // Oznamuje podujatie, nie založenie kanála — aj pri novom kanáli.
            $this->assertSame('Zverejnili sme vaše podujatie „Adventný koncert“', $mail->subject);
            $this->assertStringNotContainsString('Založili sme', $text);
            $this->assertStringContainsString('/pozvanka/', (string) $mail->actionUrl);
            $this->assertStringNotContainsString('email/unsubscribe', $text);
            $this->assertStringContainsString('/pre-organizatorov', $text);

            // Technický e-mail: ani hlavička na odhlásenie jedným klikom.
            $email = new Email;
            foreach ($mail->callbacks as $callback) {
                $callback($email);
            }
            $this->assertFalse($email->getHeaders()->has('List-Unsubscribe'));

            return true;
        });
    }
}
