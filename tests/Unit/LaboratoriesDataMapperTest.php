<?php

namespace Tests\Unit;

use App\Services\Cab\Academy\LaboratoriesDataMapper;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LaboratoriesDataMapperTest extends TestCase
{
    #[Test]
    public function it_maps_a_card_and_a_detail_from_the_site_payload(): void
    {
        $mapper = new LaboratoriesDataMapper();

        $cards = $mapper->mapList([
            [
                'id' => 4,
                'slug' => 'bancada-cvt',
                'nome' => 'Bancada CVT',
                'logo_url' => 'https://crm.cambioautomaticodobrasil.com.br/storage/labs/cvt.webp',
                'descricao_curta' => 'Produz material de CVT.',
                'atuacao' => 'reformas',
                'cidade' => 'Curitiba',
                'estado' => 'PR',
                'pais' => 'Brasil',
                'endereco_completo' => 'Rua A, 10, Centro, Curitiba, PR, Brasil',
                'latitude' => -25.4284,
                'longitude' => -49.2733,
                'cambios' => ['09G', '6T40'],
            ],
            [
                'id' => 9,
                'slug' => '',
                'nome' => '',
            ],
        ]);

        $this->assertCount(1, $cards);
        $this->assertSame('reformas', $cards[0]['role']);
        $this->assertSame('Especialista em reformas e reparos de transmissões', $cards[0]['roleLabel']);
        $this->assertSame('bancada-cvt', $cards[0]['slug']);
        $this->assertSame(-25.4284, $cards[0]['coordinates']['lat']);
        $this->assertSame(['09G', '6T40'], $cards[0]['cambios']);

        $detail = $mapper->mapDetail([
            'id' => 4,
            'slug' => 'bancada-cvt',
            'nome' => 'Bancada CVT',
            'logo_url' => '',
            'descricao_curta' => '',
            'atuacao' => 'fluidos',
            'cidade' => '',
            'estado' => '',
            'pais' => '',
            'endereco_completo' => '',
            'latitude' => '',
            'longitude' => '',
            'cambios' => ['09G', '  ', 'JF015E', '09G', 12],
            'descricao' => "Mede a correia.\n\nPublica o procedimento.",
            'telefone' => '',
            'whatsapp' => '',
            'email' => 'nao-e-email',
            'site' => 'javascript:alert(1)',
            'video_url' => 'https://www.youtube.com/watch?v=IHbINjAeAAs',
            'video_arquivo_url' => '',
            'logradouro' => 'Rua A',
            'numero' => '10',
            'bairro' => 'Centro',
            'fotos' => [
                ['id' => 1, 'url' => 'https://crm.example.com/storage/a.webp', 'legenda' => 'Bancada', 'ordem' => 2],
                ['id' => 3, 'url' => 'https://crm.example.com/storage/b.webp', 'legenda' => null, 'ordem' => 0],
                ['id' => 2, 'url' => '', 'legenda' => 'Sem arquivo', 'ordem' => 1],
            ],
            'tecnicos' => [
                [
                    'id' => 7,
                    'nome' => 'Ana Luz',
                    'foto_url' => 'https://crm.example.com/storage/ana.webp',
                    'descricao_curta' => 'Audita CVT.',
                    'atividades' => '',
                    'ordem' => 1,
                ],
            ],
        ]);

        $this->assertNotNull($detail);
        $this->assertSame('fluidos', $detail['atuacao']);
        $this->assertNull($detail['latitude']);
        $this->assertNull($detail['longitude']);
        $this->assertNull($detail['email']);
        $this->assertNull($detail['site']);
        $this->assertSame('https://www.youtube.com/watch?v=IHbINjAeAAs', $detail['video_url']);
        $this->assertNull($detail['video_arquivo_url']);
        $this->assertSame(['09G', 'JF015E'], $detail['cambios']);
        $this->assertSame([3, 1], array_column($detail['fotos'], 'id'));
        $this->assertCount(2, $detail['fotos']);
        $this->assertSame('Ana Luz', $detail['tecnicos'][0]['nome']);
        $this->assertNull($detail['tecnicos'][0]['atividades']);
        $this->assertStringContainsString("\n", $detail['descricao']);
    }

    #[Test]
    public function an_uploaded_video_is_kept_and_empty_lists_stay_empty(): void
    {
        $detail = (new LaboratoriesDataMapper())->mapDetail([
            'id' => 8,
            'slug' => 'bancada-fluidos',
            'nome' => 'Bancada de fluídos',
            'atuacao' => 'fluidos',
            'video_url' => null,
            'video_arquivo_url' => 'https://crm.cambioautomaticodobrasil.com.br/storage/labs/peca.mp4',
            'cambios' => [],
            'fotos' => [],
            'tecnicos' => [],
        ]);

        $this->assertNotNull($detail);
        $this->assertSame('Diagnóstico e trocas de fluídos', (new LaboratoriesDataMapper())->mapList([
            [
                'id' => 8,
                'slug' => 'bancada-fluidos',
                'nome' => 'Bancada de fluídos',
                'atuacao' => 'fluidos',
            ],
        ])[0]['roleLabel']);
        $this->assertNull($detail['video_url']);
        $this->assertSame('https://crm.cambioautomaticodobrasil.com.br/storage/labs/peca.mp4', $detail['video_arquivo_url']);
        $this->assertSame([], $detail['cambios']);
        $this->assertSame([], $detail['fotos']);
        $this->assertSame([], $detail['tecnicos']);
    }

    #[Test]
    public function a_map_point_outside_brazil_is_kept(): void
    {
        $row = [
            'id' => 3,
            'slug' => 'lisboa',
            'nome' => 'Bancada Lisboa',
            'atuacao' => 'reformas',
            'latitude' => 38.7223,
            'longitude' => -9.1393,
            'cidade' => 'Lisboa',
            'estado' => 'Lisboa',
            'pais' => 'Portugal',
            'cambios' => [],
        ];

        $mapper = new LaboratoriesDataMapper();
        $card = $mapper->mapList([$row])[0];
        $detail = $mapper->mapDetail($row);

        $this->assertNotNull($detail);
        $this->assertEqualsWithDelta(38.7223, $card['coordinates']['lat'], 0.0001);
        $this->assertEqualsWithDelta(-9.1393, $card['coordinates']['lng'], 0.0001);
        $this->assertEqualsWithDelta(38.7223, $detail['latitude'], 0.0001);
        $this->assertEqualsWithDelta(-9.1393, $detail['longitude'], 0.0001);
    }
}
