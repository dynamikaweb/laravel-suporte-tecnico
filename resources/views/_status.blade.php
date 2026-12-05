@use('DynamikaSolucoesWeb\SuporteTecnico\Http\Controllers\Telas\SuporteController', 'Telas')
<span class="badge st-status" style="background-color: {{ Telas::cor($chamado['cor_status'] ?? null) }}">{{ $chamado['status'] ?? 'Aberto' }}</span>
