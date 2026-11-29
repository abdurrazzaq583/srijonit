<?php

namespace App\Models;

use Database\Factories\LoginPageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LoginPage extends Model
{
    use HasFactory;

    protected $table = 'login_pages';

    protected $fillable = [
        'field_name',
        'field_value',
        'field_type',
    ];

    public static function getPageConfig(): array
    {
        $fields = static::all();

        $config = [];
        foreach ($fields as $field) {
            $config[$field->field_name] = $field->castValue();
        }

        return $config;
    }

    public static function updatePage(array $updates): void
    {
        foreach ($updates as $key => $value) {
            $type = is_array($value) ? 'json' : gettype($value);

            if (is_array($value)) {
                $value = json_encode($value);
            }

            static::updateOrCreate(
                ['field_name' => $key],
                [
                    'field_value' => (string) $value,
                    'field_type' => $type,
                ]
            );
        }
    }

    private function castValue(): mixed
    {
        return match ($this->field_type) {
            'boolean' => filter_var($this->field_value, FILTER_VALIDATE_BOOLEAN),
            'integer' => (int) $this->field_value,
            'float' => (float) $this->field_value,
            'json' => json_decode($this->field_value, true),
            default => $this->field_value,
        };
    }

    protected static function newFactory(): LoginPageFactory
    {
        return LoginPageFactory::new();
    }
}
