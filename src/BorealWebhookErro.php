<?php

declare(strict_types=1);

namespace Boreal;

/** Webhook recusado. A mensagem nunca traz segredo, assinatura nem corpo. */
final class BorealWebhookErro extends \RuntimeException
{
    /** @var 'assinatura_ausente'|'assinatura_invalida'|'horario_vencido'|'corpo_invalido' */
    public readonly string $motivo;

    /**
     * @param 'assinatura_ausente'|'assinatura_invalida'|'horario_vencido'|'corpo_invalido' $motivo
     */
    public function __construct(string $motivo)
    {
        parent::__construct(match ($motivo) {
            'assinatura_ausente' => 'Webhook sem assinatura válida no cabeçalho Boreal-Assinatura',
            'assinatura_invalida' => 'Assinatura do webhook não confere',
            'horario_vencido' => 'Webhook fora da janela de 5 minutos',
            'corpo_invalido' => 'Corpo do webhook não é um objeto JSON',
        });
        $this->motivo = $motivo;
    }
}
