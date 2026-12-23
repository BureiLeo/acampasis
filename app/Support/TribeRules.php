<?php

namespace App\Support;

use App\Models\Registration;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class TribeRules
{
    private function normalize(string $value): string
    {
        $value = preg_replace('/^\s*\[(?:demo|teste)\]\s*/iu', '', $value);

        return trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower(Str::ascii($value))));
    }

    /** @return array{edges:array<int,list<int>>,errors:array<int,string>} */
    public function graph(Collection $rows): array
    {
        $names = $surnames = $edges = $errors = $links = [];
        foreach ($rows as $row) {
            $id = $row->id ?? 0;
            $name = $this->normalize($row->name);
            $names[$name][] = $id;
            $edges[$id] = [];
            $links[$id] = $row->details['separate_from'] ?? '';
            $tokens = array_diff(array_slice(explode(' ', $name), 1), ['de', 'da', 'das', 'do', 'dos', 'e', 'd', 'junior', 'jr', 'filho', 'neto', 'sobrinho']);
            foreach (array_unique($tokens) as $part) {
                foreach ($surnames[$part] ?? [] as $peer) {
                    $edges[$id][$peer] = $peer;
                    $edges[$peer][$id] = $id;
                }
                $surnames[$part][] = $id;
            }
        }
        foreach ($links as $id => $raw) {
            foreach (preg_split('/[,;\r\n]+/', $raw) as $value) {
                $value = trim($value);
                if ($value === '') {
                    continue;
                }
                $matches = preg_match('/^#(\d+)$/D', $value, $match) ? [(int) $match[1]] : ($names[$this->normalize($value)] ?? []);
                if (count($matches) !== 1 || ! isset($edges[$matches[0]]) || $matches[0] === $id || ($matches[0] === 0 && isset($match[1]))) {
                    $errors[$id] = "Ficha #$id: confira o vínculo com “{$value}”. Use o nome completo ou # seguido do número da ficha de outro campista desta edição.";

                    continue;
                }
                $peer = $matches[0];
                $edges[$id][$peer] = $peer;
                $edges[$peer][$id] = $id;
            }
        }

        return ['edges' => array_map('array_values', $edges), 'errors' => $errors];
    }

    public function problem(Collection $rows, ?int $only = null): ?string
    {
        $graph = $this->graph($rows);
        $colors = [];
        $sizes = array_fill_keys(array_keys(Registration::TRIBES), 0);
        foreach ($rows as $row) {
            $id = $row->id ?? 0;
            $color = $row->details['tribe'] ?? '';
            if (! isset($sizes[$color])) {
                if ($only === null) {
                    return 'Escolha uma cor para todos os campistas antes de salvar.';
                }

                continue;
            }
            $colors[$id] = $color;
            $sizes[$color]++;
        }
        foreach ($colors as $id => $color) {
            if ($only !== null && $only !== $id) {
                continue;
            }
            if (isset($graph['errors'][$id])) {
                return $graph['errors'][$id];
            }
            foreach ($graph['edges'][$id] as $peer) {
                if (($colors[$peer] ?? null) === $color) {
                    return "Conflito na tribo $color com a ficha #$peer. Separe os campistas com sobrenome igual ou vínculo informado.";
                }
            }
        }

        return max($sizes) - min($sizes) > 1 ? 'Distribua pelo Quadrante. A diferença entre tribos deve ser de no máximo uma pessoa.' : null;
    }
}
