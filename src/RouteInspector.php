<?php

declare(strict_types=1);

namespace SimpleRoute;

final class RouteInspector
{
    /** @param array<string, mixed> $route @return array<string, mixed> */
    public function inspect(array $route): array
    {
        $roads = [];
        $waterCrossings = [];
        $structures = [];

        foreach (($route['legs'] ?? []) as $leg) {
            if (!is_array($leg)) {
                continue;
            }

            foreach (($leg['steps'] ?? []) as $step) {
                if (!is_array($step)) {
                    continue;
                }

                $name = trim((string) ($step['name'] ?? ''));
                $ref = trim((string) ($step['ref'] ?? ''));
                $mode = strtolower(trim((string) ($step['mode'] ?? '')));
                $distance = max(0.0, (float) ($step['distance'] ?? 0));
                $duration = max(0.0, (float) ($step['duration'] ?? 0));
                $display = $name !== '' ? $name : ($ref !== '' ? $ref : 'Unnamed road');
                $key = $this->lower($display . '|' . $ref);

                if (!isset($roads[$key])) {
                    $roads[$key] = [
                        'name' => $display,
                        'ref' => $ref !== '' ? $ref : null,
                        'distance_m' => 0.0,
                        'duration_s' => 0.0,
                    ];
                }
                $roads[$key]['distance_m'] += $distance;
                $roads[$key]['duration_s'] += $duration;

                $combined = $this->lower($name . ' ' . $ref);
                if ($mode === 'ferry' || preg_match('/\b(ferry|feribot|vapur|boat)\b/u', $combined) === 1) {
                    $waterCrossings[] = $this->featureFromStep($step, 'ferry');
                }

                if (preg_match('/(bridge|köprü|kopru|viaduct|viyadük|viyaduk)/u', $combined) === 1) {
                    $structures[] = $this->featureFromStep($step, 'bridge');
                } elseif (preg_match('/(tunnel|tünel|tunel)/u', $combined) === 1) {
                    $structures[] = $this->featureFromStep($step, 'tunnel');
                }
            }
        }

        $roadList = array_values($roads);
        usort($roadList, static fn (array $a, array $b): int => ((float) $b['distance_m']) <=> ((float) $a['distance_m']));
        $roadList = array_slice($roadList, 0, 14);
        foreach ($roadList as &$road) {
            $road['distance_km'] = round(((float) $road['distance_m']) / 1000, 2);
            $road['duration_min'] = (int) ceil(((float) $road['duration_s']) / 60);
            unset($road['distance_m'], $road['duration_s']);
        }
        unset($road);

        return [
            'roads' => $roadList,
            'water_crossings' => $this->uniqueFeatures($waterCrossings),
            'structures' => $this->uniqueFeatures($structures),
        ];
    }

    /** @param array<string, mixed> $step @return array<string, mixed> */
    private function featureFromStep(array $step, string $type): array
    {
        $maneuver = is_array($step['maneuver'] ?? null) ? $step['maneuver'] : [];
        $location = is_array($maneuver['location'] ?? null) ? $maneuver['location'] : [];

        return [
            'type' => $type,
            'name' => trim((string) ($step['name'] ?? '')) ?: trim((string) ($step['ref'] ?? '')) ?: ucfirst($type),
            'ref' => trim((string) ($step['ref'] ?? '')) ?: null,
            'distance_km' => round(max(0.0, (float) ($step['distance'] ?? 0)) / 1000, 2),
            'duration_min' => (int) ceil(max(0.0, (float) ($step['duration'] ?? 0)) / 60),
            'lat' => isset($location[1]) ? (float) $location[1] : null,
            'lon' => isset($location[0]) ? (float) $location[0] : null,
        ];
    }

    /** @param list<array<string, mixed>> $items @return list<array<string, mixed>> */
    private function uniqueFeatures(array $items): array
    {
        $seen = [];
        $result = [];
        foreach ($items as $item) {
            $key = $this->lower((string) ($item['type'] ?? '') . '|' . (string) ($item['name'] ?? ''));
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $result[] = $item;
        }
        return $result;
    }
    private function lower(string $value): string
    {
        return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
    }

}
