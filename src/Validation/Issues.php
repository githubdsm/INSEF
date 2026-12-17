<?php

declare(strict_types=1);

namespace Insef\Validation;

/**
 * Colección de hallazgos de calidad. Agrupa por pestaña + código + mensaje y
 * guarda los números de renglón de Excel (hasta un límite) para poder ubicarlos.
 */
final class Issues
{
    public const CRITICAL = 'critical';
    public const WARNING = 'warning';
    public const INFO = 'info';

    /** @var array<string,array<string,mixed>> */
    private array $items = [];

    public function __construct(private readonly int $maxRows = 50)
    {
    }

    public function add(string $level, ?string $sheet, string $code, string $message, ?int $row = null): void
    {
        $id = ($sheet ?? '-') . '|' . $code . '|' . $message;
        if (!isset($this->items[$id])) {
            $this->items[$id] = ['sheet' => $sheet, 'level' => $level, 'code' => $code, 'message' => $message, 'count' => 0, 'rows' => []];
        }
        $this->items[$id]['count']++;
        if ($row !== null && count($this->items[$id]['rows']) < $this->maxRows) {
            $this->items[$id]['rows'][] = $row;
        }
    }

    public function hasCritical(): bool
    {
        foreach ($this->items as $item) {
            if ($item['level'] === self::CRITICAL) {
                return true;
            }
        }
        return false;
    }

    public function count(string $level): int
    {
        return count(array_filter($this->items, static fn (array $i): bool => $i['level'] === $level));
    }

    /** @return list<array<string,mixed>> ordenados: críticos, advertencias, informativos */
    public function all(): array
    {
        $order = [self::CRITICAL => 0, self::WARNING => 1, self::INFO => 2];
        $list = array_values($this->items);
        usort($list, static fn (array $a, array $b): int => [$order[$a['level']], (string) $a['sheet']] <=> [$order[$b['level']], (string) $b['sheet']]);
        return $list;
    }
}
