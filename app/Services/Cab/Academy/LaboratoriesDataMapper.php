<?php

namespace App\Services\Cab\Academy;

class LaboratoriesDataMapper
{
    /**
     * @param  array<int, mixed>  $rows
     * @return array<int, array<string, mixed>>
     */
    public function mapList(array $rows): array
    {
        $laboratories = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $card = $this->mapCard($row);

            if ($card === null) {
                continue;
            }

            $laboratories[] = $card;
        }

        return $laboratories;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>|null
     */
    public function mapDetail(array $row): ?array
    {
        $card = $this->mapCard($row);

        if ($card === null) {
            return null;
        }

        $coordinates = $card['coordinates'];

        return [
            'id' => $card['id'],
            'nome' => $card['name'],
            'slug' => $card['slug'],
            'logo_url' => $this->nullable($card['logoUrl']),
            'descricao_curta' => $this->nullable($card['summary']),
            'descricao' => $this->nullable($this->text($row['descricao'] ?? null, true)),
            'atuacao' => $card['role'],
            'telefone' => $this->nullable($this->text($row['telefone'] ?? null)),
            'whatsapp' => $this->nullable($this->text($row['whatsapp'] ?? null)),
            'email' => $this->nullable($this->email($row['email'] ?? null)),
            'site' => $this->nullable($this->httpUrl($row['site'] ?? null)),
            'video_url' => $this->nullable($this->httpUrl($row['video_url'] ?? null)),
            'video_arquivo_url' => $this->nullable($this->httpUrl($row['video_arquivo_url'] ?? null)),
            'logradouro' => $this->nullable($this->text($row['logradouro'] ?? null)),
            'numero' => $this->nullable($this->text($row['numero'] ?? null)),
            'bairro' => $this->nullable($this->text($row['bairro'] ?? null)),
            'cidade' => $this->nullable($card['city']),
            'estado' => $this->nullable($card['state']),
            'pais' => $this->nullable($card['country']),
            'endereco_completo' => $card['address'],
            'latitude' => is_array($coordinates) ? $coordinates['lat'] : null,
            'longitude' => is_array($coordinates) ? $coordinates['lng'] : null,
            'cambios' => $card['cambios'],
            'fotos' => array_map(fn (array $item): array => [
                'id' => $item['id'],
                'url' => $item['url'],
                'legenda' => $this->nullable($item['caption']),
                'ordem' => $item['order'],
            ], $this->photos($row['fotos'] ?? null)),
            'tecnicos' => array_map(fn (array $item): array => [
                'id' => $item['id'],
                'nome' => $item['name'],
                'foto_url' => $item['photoUrl'],
                'descricao_curta' => $item['summary'],
                'atividades' => $this->nullable($item['activities']),
                'ordem' => $item['order'],
            ], $this->technicians($row['tecnicos'] ?? null)),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>|null
     */
    private function mapCard(array $row): ?array
    {
        $name = $this->text($row['nome'] ?? null);

        if ($name === '') {
            return null;
        }

        $id = is_numeric($row['id'] ?? null) ? (int) $row['id'] : 0;
        $slug = $this->text($row['slug'] ?? null);

        if ($slug === '' && $id > 0) {
            $slug = (string) $id;
        }

        if ($slug === '') {
            return null;
        }

        $role = $this->role($row['atuacao'] ?? null);

        return [
            'id' => $id,
            'slug' => $slug,
            'name' => $name,
            'logoUrl' => $this->httpUrl($row['logo_url'] ?? null),
            'summary' => $this->text($row['descricao_curta'] ?? null),
            'role' => $role,
            'roleLabel' => $this->roleLabel($role),
            'city' => $this->text($row['cidade'] ?? null),
            'state' => $this->text($row['estado'] ?? null),
            'country' => $this->text($row['pais'] ?? null),
            'address' => $this->text($row['endereco_completo'] ?? null),
            'coordinates' => $this->coordinates($row['latitude'] ?? null, $row['longitude'] ?? null),
            'cambios' => $this->cambios($row['cambios'] ?? null),
        ];
    }

    private function role(mixed $value): string
    {
        $role = mb_strtolower($this->text($value));

        return in_array($role, ['reformas', 'fluidos'], true) ? $role : '';
    }

    private function roleLabel(string $role): string
    {
        return match ($role) {
            'reformas' => 'Especialista em reformas e reparos de transmissões',
            'fluidos' => 'Diagnóstico e trocas de fluídos',
            default => '',
        };
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function photos(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $photos = [];

        foreach ($value as $item) {
            if (! is_array($item)) {
                continue;
            }

            $url = $this->httpUrl($item['url'] ?? null);

            if ($url === '') {
                continue;
            }

            $photos[] = [
                'id' => is_numeric($item['id'] ?? null) ? (int) $item['id'] : 0,
                'url' => $url,
                'caption' => $this->text($item['legenda'] ?? null),
                'order' => is_numeric($item['ordem'] ?? null) ? (int) $item['ordem'] : 0,
            ];
        }

        usort($photos, fn (array $left, array $right): int => $left['order'] <=> $right['order']);

        return $photos;
    }

    /**
     * @return array<int, string>
     */
    private function cambios(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $cambios = [];

        foreach ($value as $item) {
            if (! is_string($item)) {
                continue;
            }

            $cambio = $this->text($item);

            if ($cambio === '' || in_array($cambio, $cambios, true)) {
                continue;
            }

            $cambios[] = $cambio;
        }

        return $cambios;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function technicians(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $technicians = [];

        foreach ($value as $item) {
            if (! is_array($item)) {
                continue;
            }

            $name = $this->text($item['nome'] ?? null);

            if ($name === '') {
                continue;
            }

            $technicians[] = [
                'id' => is_numeric($item['id'] ?? null) ? (int) $item['id'] : 0,
                'name' => $name,
                'photoUrl' => $this->httpUrl($item['foto_url'] ?? null),
                'summary' => $this->text($item['descricao_curta'] ?? null),
                'activities' => $this->text($item['atividades'] ?? null, true),
                'order' => is_numeric($item['ordem'] ?? null) ? (int) $item['ordem'] : 0,
            ];
        }

        usort($technicians, fn (array $left, array $right): int => $left['order'] <=> $right['order']);

        return $technicians;
    }

    /**
     * @return array{lat: float, lng: float}|null
     */
    private function coordinates(mixed $lat, mixed $lng): ?array
    {
        if (! is_numeric($lat) || ! is_numeric($lng)) {
            return null;
        }

        if ((float) $lat === 0.0 && (float) $lng === 0.0) {
            return null;
        }

        return [
            'lat' => (float) $lat,
            'lng' => (float) $lng,
        ];
    }

    private function nullable(string $value): ?string
    {
        return $value === '' ? null : $value;
    }

    private function email(mixed $value): string
    {
        $email = $this->text($value);

        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '';
    }

    private function httpUrl(mixed $value): string
    {
        $url = $this->text($value);

        if ($url === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return '';
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);

        return in_array($scheme, ['http', 'https'], true) ? $url : '';
    }

    private function text(mixed $value, bool $preserveLines = false): string
    {
        if (! is_scalar($value)) {
            return '';
        }

        $text = trim(html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        if ($preserveLines) {
            $text = preg_replace("/[ \t]+/u", ' ', $text) ?? $text;
            $text = preg_replace("/\n{3,}/u", "\n\n", $text) ?? $text;

            return trim($text);
        }

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }
}
