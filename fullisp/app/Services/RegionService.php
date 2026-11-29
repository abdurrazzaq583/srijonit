<?php

namespace App\Services;

use Illuminate\Support\Facades\File;

class RegionService
{
    protected ?array $divisions = null;

    protected ?array $districts = null;

    protected ?array $upazilas = null;

    protected function load(string $file): array
    {
        $path = resource_path('data'.DIRECTORY_SEPARATOR.$file);

        if (! File::isFile($path)) {
            return [];
        }

        $data = json_decode(File::get($path), true);

        return is_array($data) ? $data : [];
    }

    /**
     * All 8 divisions of Bangladesh.
     *
     * @return array<int, array{id:string,name:string,bn_name:string}>
     */
    public function divisions(): array
    {
        if ($this->divisions === null) {
            $this->divisions = $this->load('bd-divisions.json')['divisions'] ?? [];
        }

        return $this->divisions;
    }

    /**
     * Districts, optionally filtered by division id.
     *
     * @return array<int, array{id:string,division_id:string,name:string,bn_name:string}>
     */
    public function districts(?string $divisionId = null): array
    {
        if ($this->districts === null) {
            $this->districts = $this->load('bd-districts.json')['districts'] ?? [];
        }

        return $this->filter($this->districts, 'division_id', $divisionId);
    }

    /**
     * Upazilas (thanas), optionally filtered by district id.
     *
     * @return array<int, array{id:string,district_id:string,name:string,bn_name:string}>
     */
    public function upazilas(?string $districtId = null): array
    {
        if ($this->upazilas === null) {
            $this->upazilas = $this->load('bd-upazilas.json')['upazilas'] ?? [];
        }

        return $this->filter($this->upazilas, 'district_id', $districtId);
    }

    private function filter(array $rows, string $key, ?string $value): array
    {
        if ($value === null || $value === '') {
            return array_values($rows);
        }

        return array_values(array_filter(
            $rows,
            fn ($row) => (string) ($row[$key] ?? '') === (string) $value
        ));
    }
}
