<?php

namespace App\Enums;

/**
 * Andamento da comissão. Independe do pagamento e das tarefas da Work Queue (ADR 0008).
 */
enum CommissionStatus: string
{
    case Inquiry = 'inquiry';
    case Quotation = 'quotation';
    case AwaitingPayment = 'awaiting_payment';
    case Accepted = 'accepted';
    case InProgress = 'in_progress';
    case Review = 'review';
    case Completed = 'completed';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    /**
     * Próximos status permitidos a partir deste.
     *
     * @return list<self>
     */
    public function transitions(): array
    {
        return match ($this) {
            self::Inquiry => [self::Quotation, self::Accepted, self::Cancelled],
            self::Quotation => [self::AwaitingPayment, self::Accepted, self::Inquiry, self::Cancelled],
            self::AwaitingPayment => [self::Accepted, self::Quotation, self::Cancelled],
            self::Accepted => [self::InProgress, self::Cancelled],
            self::InProgress => [self::Review, self::Completed, self::Cancelled],
            // Revisões: volta para produção quantas vezes precisar
            self::Review => [self::InProgress, self::Completed, self::Cancelled],
            self::Completed => [self::Delivered, self::Review, self::InProgress, self::Cancelled],
            // Reabrir (ADR 0019): entregue volta à produção; cancelada volta a ser consulta
            self::Delivered => [self::InProgress],
            self::Cancelled => [self::Inquiry],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->transitions(), true);
    }

    // Entregue e cancelada encerram a comissão (dá para reabrir: transitions)
    public function isFinal(): bool
    {
        return $this === self::Delivered || $this === self::Cancelled;
    }

    // Em andamento de fato (conta como "ativa" para indicadores e limites de plano)
    public function isActive(): bool
    {
        return ! $this->isFinal();
    }

    // Só comissões encerradas (ou concluídas) podem ir para o arquivo
    public function canBeArchived(): bool
    {
        return $this->isFinal() || $this === self::Completed;
    }

    /**
     * @return list<string>
     */
    public static function activeValues(): array
    {
        return array_values(array_map(
            fn (self $s) => $s->value,
            array_filter(self::cases(), fn (self $s) => $s->isActive()),
        ));
    }
}
