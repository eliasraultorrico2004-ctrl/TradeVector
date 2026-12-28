<?php

namespace Tests\Feature;

use App\Support\BobAmount;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Valores límite monetarios, sin usar el conversor como oráculo de sus propias comprobaciones. */
class BobAmountTest extends TestCase
{
    /** Importes conocidos preservan centavos, coma decimal y ceros iniciales sin redondeos. */
    public function test_el_precio_se_convierte_y_presenta_con_centavos_exactos(): void
    {
        $this->assertSame(105, BobAmount::parse('001,05'));
        $this->assertSame(10, BobAmount::parse('0.10'));
        $this->assertSame('1234.56', BobAmount::decimal(123456));
        $this->assertSame('Bs 1.234,56', BobAmount::display(123456));
        $this->assertSame(9007199254740991, BobAmount::parse('90071992547409.91'));
    }

    /** Cero, notación científica, decimales extra, floats y desbordamientos se rechazan explícitamente. */
    public function test_los_importes_invalidos_no_se_redondean_ni_se_desbordan(): void
    {
        foreach (['0', '-1', '1e3', '1.234', '1.000,00', '90071992547409.92', 1.5, ['10']] as $invalid) {
            try {
                BobAmount::parse($invalid);
                $this->fail('Se aceptó un importe inválido.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('price', $exception->errors());
            }
        }
        $this->assertSame(0, BobAmount::parse('0', 'min_price', true));
    }
}
