<?php

namespace Tests\Unit\Notices;

use App\Services\Notices\BulletinSource;
use ReflectionMethod;
use Tests\TestCase;

class BulletinSourceTest extends TestCase
{
    public function test_large_inline_styles_and_scripts_do_not_reach_the_text(): void
    {
        // Viac ako pcre.backtrack_limit — na takej stránke čistenie predtým ticho zlyhalo.
        $filler = str_repeat('.a { width: 100% } ', 80000);
        $html = "<html><head><style>{$filler}</style><SCRIPT type=\"x\">if (a < b) { x = '</p>' }\n{$filler}</SCRIPT></head>"
            ."<body><!-- {$filler} - -> --><p>Silvestrovská akadémia</p><svg><path/></svg><p>30. 12. 2026</p></body></html>";

        $method = new ReflectionMethod(BulletinSource::class, 'htmlToText');
        $text = $method->invoke(app(BulletinSource::class), $html);

        $this->assertSame("Silvestrovská akadémia\n30. 12. 2026", $text);
    }
}
