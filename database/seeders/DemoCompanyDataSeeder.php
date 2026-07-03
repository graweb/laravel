<?php

namespace Database\Seeders;

use App\Models\Catalog;
use App\Models\Company;
use App\Models\CompanyCatalog;
use App\Models\CompanyFile;
use App\Models\CompanyMemberGcp;
use App\Models\InternationalExperience;
use App\Models\MemberPhone;
use App\Models\ProductCompany;
use App\Models\Products;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DemoCompanyDataSeeder extends Seeder
{
    private const SITE_URL = 'https://teste.tribomoto.com.br';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $users = collect(range(1, 50))->map(function (int $index): User {
                return User::firstOrCreate(
                    ['email' => sprintf('empresa-demo-%02d@example.com', $index)],
                    [
                        'name' => sprintf('Empresa Demo %02d', $index),
                        'password' => 'password',
                    ]
                );
            });

            $products = collect(range(1, 50))->map(function (int $index): Products {
                $hscode = str_pad((string) (1000000000 + $index), 10, '0', STR_PAD_LEFT);

                return Products::updateOrCreate(
                    ['hscode' => $hscode],
                    ['product' => sprintf('Produto Demo %02d', $index)]
                );
            });

            $companies = $users->values()->map(function (User $user, int $index): Company {
                $companyNumber = $index + 1;
                $cnpj = $this->makeCnpj($companyNumber);

                return Company::updateOrCreate(
                    ['cnpj' => $cnpj],
                    [
                        'user_id' => $user->id,
                        'fantasy_name' => sprintf('Fantasia Demo %02d', $companyNumber),
                        'company_name' => sprintf('Empresa Demo LTDA %02d', $companyNumber),
                        'is_managed_by_woman' => $companyNumber % 2 === 0,
                        'alias' => sprintf('empresa-demo-%02d', $companyNumber),
                        'international_name' => sprintf('Demo Company %02d International', $companyNumber),
                        'description' => sprintf(
                            'Empresa de demonstracao %02d criada automaticamente para popular o ambiente.',
                            $companyNumber
                        ),
                        'website' => $this->siteUrl(sprintf('/company/empresa-demo-%02d', $companyNumber)),
                        'marketplace' => null,
                        'facebook' => null,
                        'instagram' => null,
                        'linkedin' => null,
                        'youtube' => null,
                        'wechat' => null,
                        'publish_state' => 'published',
                        'is_visible' => true,
                    ]
                );
            });

            $companies->values()->chunk(10)->values()->each(function (Collection $companyChunk, int $groupIndex): void {
                $this->seedCatalogGroup($companyChunk, $groupIndex + 1);
            });

            $companies->each(function (Company $company) use ($products): void {
                $companyNumber = (int) $company->id;

                $this->seedCompanyFiles($company, $companyNumber);
                $this->seedCompanyStatus($company);
                $this->seedInternationalExperiences($company);

                $products->each(function (Products $product, int $productIndex) use ($company, $companyNumber): void {
                    /** @var ProductCompany $productCompany */
                    $productCompany = ProductCompany::updateOrCreate(
                        [
                            'company_id' => $company->id,
                            'product_id' => $product->id,
                        ],
                        [
                            'user_id' => $company->user_id,
                            'business_name' => sprintf('%s - %s', $company->fantasy_name, $product->product),
                            'product_type' => 'exportacao',
                            'is_active' => true,
                            'description' => sprintf(
                                'Associacao entre %s e %s para dados de demonstracao.',
                                $company->fantasy_name,
                                $product->product
                            ),
                        ]
                    );

                    if ($productIndex < 6) {
                        $this->seedProductFile($productCompany, $companyNumber, $productIndex + 1);
                    }
                });

                collect(range(1, 5))->each(function (int $memberIndex) use ($company): void {
                    $fullIndex = (($company->id - 1) * 5) + $memberIndex;

                    /** @var CompanyMemberGcp $member */
                    $member = CompanyMemberGcp::updateOrCreate(
                        ['cpf' => $this->makeCpf($fullIndex)],
                        [
                            'company_id' => $company->id,
                            'name' => sprintf('Membro %02d', $memberIndex),
                            'last_name' => sprintf('Empresa %02d', $company->id),
                            'email' => sprintf('membro-%02d-empresa-%02d@example.com', $memberIndex, $company->id),
                            'position' => match ($memberIndex) {
                                1 => 'Diretor',
                                2 => 'Gerente',
                                3 => 'Analista',
                                4 => 'Assistente',
                                default => 'Coordenador',
                            },
                            'user_profile' => match ($memberIndex) {
                                1 => 'admin',
                                2 => 'manager',
                                default => 'member',
                            },
                            'languages' => json_encode(['pt-BR', 'en-US']),
                        ]
                    );

                    MemberPhone::query()->updateOrInsert(
                        [
                            'member_id' => $member->id,
                            'country_code' => '+55',
                            'phone_number' => sprintf('1199000%04d', $member->id),
                        ],
                        [
                            'updated_at' => now(),
                            'created_at' => now(),
                        ]
                    );
                });
            });
        });
    }

    private function seedCompanyFiles(Company $company, int $companyNumber): void
    {
        $definitions = [
            [
                'file_type' => 'logo',
                'title' => 'Logo da empresa',
                'relative_path' => sprintf('files/companies/%d/logos/logo-%02d.png', $company->id, $companyNumber),
                'label' => sprintf('Company %02d Logo', $companyNumber),
                'accent' => [25, 118, 210],
            ],
            [
                'file_type' => 'brochure',
                'title' => 'Brochura institucional',
                'relative_path' => sprintf('files/companies/%d/brochures/brochure-%02d.png', $company->id, $companyNumber),
                'label' => sprintf('Company %02d Brochure', $companyNumber),
                'accent' => [43, 174, 102],
            ],
            [
                'file_type' => 'certification',
                'title' => 'Certificacao principal',
                'relative_path' => sprintf('files/companies/%d/certifications/certification-%02d.png', $company->id, $companyNumber),
                'label' => sprintf('Company %02d Certification', $companyNumber),
                'accent' => [239, 108, 0],
            ],
            [
                'file_type' => 'photo',
                'title' => 'Foto institucional 01',
                'relative_path' => sprintf('files/companies/%d/photos/photo-%02d-01.png', $company->id, $companyNumber),
                'label' => sprintf('Company %02d Photo 01', $companyNumber),
                'accent' => [123, 31, 162],
            ],
            [
                'file_type' => 'photo',
                'title' => 'Foto institucional 02',
                'relative_path' => sprintf('files/companies/%d/photos/photo-%02d-02.png', $company->id, $companyNumber),
                'label' => sprintf('Company %02d Photo 02', $companyNumber),
                'accent' => [216, 27, 96],
            ],
        ];

        foreach ($definitions as $definition) {
            $this->storePng($definition['relative_path'], $definition['label'], $definition['accent']);

            CompanyFile::updateOrCreate(
                [
                    'company_id' => $company->id,
                    'file_type' => $definition['file_type'],
                    'title' => $definition['title'],
                ],
                [
                    'url' => $this->publicUrl($definition['relative_path']),
                ]
            );
        }
    }

    private function seedCatalogGroup(Collection $companies, int $groupNumber): void
    {
        $firstCompany = $companies->first();

        if (! $firstCompany instanceof Company) {
            return;
        }

        $relativePath = sprintf('files/catalogs/%d/catalog-%02d.png', $firstCompany->id, $groupNumber);
        $title = sprintf('Catalogo Demo Grupo %02d', $groupNumber);

        $this->storePng($relativePath, sprintf('Catalog Group %02d', $groupNumber), [93, 64, 55]);

        $catalog = Catalog::updateOrCreate(
            [
                'user_id' => $firstCompany->user_id,
                'title' => $title,
            ],
            [
                'start_date' => now()->subMonths(3)->toDateString(),
                'end_date' => now()->addMonths(9)->toDateString(),
                'url' => $this->publicUrl($relativePath),
                'description' => sprintf(
                    'Catalogo demonstrativo do grupo %02d com varias empresas vinculadas.',
                    $groupNumber
                ),
                'situation' => true,
            ]
        );

        $companies->each(function (Company $company) use ($catalog): void {
            CompanyCatalog::query()->updateOrInsert(
                [
                    'company_id' => $company->id,
                    'catalog_id' => $catalog->id,
                ],
                [
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        });
    }

    private function seedCompanyStatus(Company $company): void
    {
        DB::table('company_statuses')->updateOrInsert(
            ['company_id' => $company->id],
            [
                'publish_state' => $company->publish_state ?? 'published',
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }

    private function seedInternationalExperiences(Company $company): void
    {
        $experiences = [
            [
                'name' => 'Feira Internacional de Negocios',
                'year' => 2023,
                'experience_type' => 'feira',
            ],
            [
                'name' => 'Missao Comercial Internacional',
                'year' => 2024,
                'experience_type' => 'missao',
            ],
        ];

        foreach ($experiences as $experience) {
            InternationalExperience::updateOrCreate(
                [
                    'company_id' => $company->id,
                    'name' => $experience['name'],
                    'year' => $experience['year'],
                    'experience_type' => $experience['experience_type'],
                ],
                []
            );
        }
    }

    private function seedProductFile(ProductCompany $productCompany, int $companyNumber, int $productIndex): void
    {
        $definitions = [
            1 => [
                'title' => 'Premiacao PDF',
                'file_type' => 'Premiacoes',
                'extension' => 'pdf',
                'writer' => 'storePdf',
                'label' => sprintf('Company %02d Award PDF', $companyNumber),
            ],
            2 => [
                'title' => 'Foto do produto',
                'file_type' => 'Foto Produto',
                'extension' => 'png',
                'writer' => 'storePng',
                'label' => sprintf('Company %02d Product Photo', $companyNumber),
            ],
            3 => [
                'title' => 'Ficha tecnica',
                'file_type' => 'Ficha Tecnica',
                'extension' => 'pdf',
                'writer' => 'storePdf',
                'label' => sprintf('Company %02d Technical Sheet', $companyNumber),
            ],
            4 => [
                'title' => 'Ficha de logistica',
                'file_type' => 'Ficha de Logistica',
                'extension' => 'png',
                'writer' => 'storePng',
                'label' => sprintf('Company %02d Logistics Sheet', $companyNumber),
            ],
        ];

        if (! isset($definitions[$productIndex])) {
            return;
        }

        $definition = $definitions[$productIndex];
        $relativePath = sprintf(
            'files/products/%d/awards/%s-%d.%s',
            $companyNumber,
            $this->slugify($definition['title']),
            $productCompany->id,
            $definition['extension']
        );

        $this->{$definition['writer']}($relativePath, $definition['label'], $this->fileAccent($productIndex));

        DB::table('product_files')->updateOrInsert(
            [
                'product_company_id' => $productCompany->id,
                'file_type' => $definition['file_type'],
                'title' => $definition['title'],
            ],
            [
                'url' => $this->publicUrl($relativePath),
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }

    private function storePng(string $relativePath, string $label, array $accent): void
    {
        if (Storage::disk('public')->exists($relativePath)) {
            return;
        }

        $width = 1200;
        $height = 800;
        $image = imagecreatetruecolor($width, $height);

        $background = imagecolorallocate($image, $accent[0], $accent[1], $accent[2]);
        $stripe = imagecolorallocate($image, min($accent[0] + 35, 255), min($accent[1] + 35, 255), min($accent[2] + 35, 255));
        $white = imagecolorallocate($image, 255, 255, 255);
        $dark = imagecolorallocate($image, 20, 20, 20);

        imagefilledrectangle($image, 0, 0, $width, $height, $background);
        imagefilledellipse($image, $width - 180, 150, 360, 360, $stripe);
        imagefilledellipse($image, 180, $height - 140, 280, 280, $stripe);

        $lines = explode("\n", wordwrap($label, 24, "\n", true));
        $y = 300;

        foreach ($lines as $line) {
            imagestring($image, 5, 80, $y, $line, $white);
            $y += 32;
        }

        imagestring($image, 3, 80, $y + 18, 'Seeded by Laravel', $dark);
        imagestring($image, 3, 80, $y + 42, 'storage/app/public/' . $relativePath, $dark);

        ob_start();
        imagepng($image);
        $binary = (string) ob_get_clean();
        imagedestroy($image);

        Storage::disk('public')->put($relativePath, $binary);
    }

    private function storePdf(string $relativePath, string $label, array $accent): void
    {
        if (Storage::disk('public')->exists($relativePath)) {
            return;
        }

        $pdf = $this->buildSimplePdf($label, $accent);
        Storage::disk('public')->put($relativePath, $pdf);
    }

    private function publicUrl(string $relativePath): string
    {
        return rtrim(self::SITE_URL, '/') . '/storage/' . ltrim($relativePath, '/');
    }

    private function siteUrl(string $path): string
    {
        return rtrim(self::SITE_URL, '/') . '/' . ltrim($path, '/');
    }

    private function buildSimplePdf(string $title, array $accent): string
    {
        $content = sprintf(
            "BT /F1 24 Tf 72 760 Td (%s) Tj ET\nBT /F1 14 Tf 72 720 Td (Seed data file stored in Laravel public disk.) Tj ET\nBT /F1 14 Tf 72 694 Td (Accent: %d,%d,%d) Tj ET",
            $this->escapePdfText($title),
            $accent[0],
            $accent[1],
            $accent[2]
        );

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            sprintf("<< /Length %d >>\nstream\n%s\nendstream", strlen($content), $content),
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $index => $object) {
            $offsets[$index + 1] = strlen($pdf);
            $pdf .= sprintf("%d 0 obj\n%s\nendobj\n", $index + 1, $object);
        }

        $xrefStart = strlen($pdf);
        $pdf .= "xref\n";
        $pdf .= "0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";

        for ($index = 1; $index <= count($objects); $index++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$index]);
        }

        $pdf .= "trailer\n";
        $pdf .= sprintf("<< /Size %d /Root 1 0 R >>\n", count($objects) + 1);
        $pdf .= "startxref\n";
        $pdf .= $xrefStart . "\n";
        $pdf .= "%%EOF\n";

        return $pdf;
    }

    private function escapePdfText(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }

    private function fileAccent(int $index): array
    {
        return match ($index) {
            1 => [244, 67, 54],
            2 => [33, 150, 243],
            3 => [76, 175, 80],
            default => [255, 152, 0],
        };
    }

    private function slugify(string $value): string
    {
        $value = strtolower($value);
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? $value;
        $value = trim($value, '-');

        return $value !== '' ? $value : 'file';
    }

    private function makeCnpj(int $index): string
    {
        $digits = str_pad((string) (10000000000000 + $index), 14, '0', STR_PAD_LEFT);

        return sprintf(
            '%s.%s.%s/%s-%s',
            substr($digits, 0, 2),
            substr($digits, 2, 3),
            substr($digits, 5, 3),
            substr($digits, 8, 4),
            substr($digits, 12, 2)
        );
    }

    private function makeCpf(int $index): string
    {
        $digits = str_pad((string) (10000000000 + $index), 11, '0', STR_PAD_LEFT);

        return sprintf(
            '%s.%s.%s-%s',
            substr($digits, 0, 3),
            substr($digits, 3, 3),
            substr($digits, 6, 3),
            substr($digits, 9, 2)
        );
    }
}
