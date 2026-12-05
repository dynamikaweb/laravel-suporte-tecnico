@if (! empty($chamado['tem_nova_mensagem_dynamika']) && ! \DynamikaSolucoesWeb\SuporteTecnico\SuporteTecnico::encerrado($chamado))
    <span class="badge rounded-pill text-bg-danger st-resposta-nova">
        <span class="st-pulso" aria-hidden="true"></span>
        Resposta nova
    </span>
@endif
