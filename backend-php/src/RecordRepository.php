<?php
declare(strict_types=1);

namespace App;

/** Read-only catalog backed by the research dataset CSV (dataset/covertype_sample.csv). */
final class RecordRepository
{
    /** @var list<array<string,int|float|string>>|null */
    private ?array $rows = null;

    public function __construct(private readonly string $csvPath)
    {
    }

    /** @return list<array<string,int|float|string>> */
    private function load(): array
    {
        if ($this->rows !== null) {
            return $this->rows;
        }
        $this->rows = [];
        if (!is_readable($this->csvPath) || ($h = fopen($this->csvPath, 'r')) === false) {
            return $this->rows;
        }
        $header = fgetcsv($h, 0, ',', '"', '');
        while ($header !== false && ($line = fgetcsv($h, 0, ',', '"', '')) !== false) {
            if (count($line) !== count($header)) {
                continue;
            }
            $row = ['id' => count($this->rows) + 1];
            foreach ($header as $i => $col) {
                $row[(string) $col] = $line[$i] + 0;
            }
            $this->rows[] = $row;
        }
        fclose($h);
        return $this->rows;
    }

    /** @return array{items: list<array<string,int|float|string>>, total:int, page:int, limit:int} */
    public function paginate(int $page, int $limit): array
    {
        $page = max(1, $page);
        $limit = min(100, max(1, $limit));
        $all = $this->load();
        return ['items' => array_slice($all, ($page - 1) * $limit, $limit), 'total' => count($all),
            'page' => $page, 'limit' => $limit];
    }

    /** @return array<string,int|float|string>|null */
    public function find(int $id): ?array
    {
        return $this->load()[$id - 1] ?? null;
    }
}
