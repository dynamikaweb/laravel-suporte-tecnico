<?php

namespace DynamikaSolucoesWeb\SuporteTecnico\Tests;

use DynamikaSolucoesWeb\SuporteTecnico\Html;

class HtmlTest extends TestCase
{
    public function test_html_do_editor_fica_so_com_formatacao(): void
    {
        $html = Html::deEditor('<p><strong>Tela</strong> <a href="javascript:x()">a</a><img src="https://x/y.png"></p><script>alert(1)</script><iframe src="https://x"></iframe><ul><li>Passo</li></ul>');

        $this->assertStringContainsString('<strong>Tela</strong>', $html);
        $this->assertStringContainsString('<ul><li>Passo</li></ul>', $html);
        $this->assertDoesNotMatchRegularExpression('/<(img|script|iframe)|javascript:/', $html);
    }

    public function test_editor_vazio_vira_texto_vazio(): void
    {
        $this->assertSame('', Html::deEditor('<p><br></p>'));
        $this->assertSame('', Html::deEditor('<p>&nbsp;</p>'));
        $this->assertSame('', Html::deEditor('<p><img src="https://x/y.png"></p>'));
    }
}
