<?php

/**
 * Extrae exclusivamente nombres y referencias de la tabla pública del INE.
 * Uso: php scripts/importar-ubicaciones.php archivo.html destino.json.
 * No ejecuta JavaScript remoto ni importa población o datos personales.
 */
if ($argc !== 3) {
    fwrite(STDERR, "Indica el HTML descargado y el archivo JSON de destino.\n");
    exit(1);
}
$source = file_get_contents($argv[1]);
$departments = ['chuquisaca' => 'Chuquisaca', 'lapaz' => 'La Paz', 'cochabamba' => 'Cochabamba', 'oruro' => 'Oruro', 'potosi' => 'Potosí', 'tarija' => 'Tarija', 'santacruz' => 'Santa Cruz', 'beni' => 'Beni', 'pando' => 'Pando'];
$result = ['source_url' => 'https://cpv2024.ine.gob.bo/', 'retrieved_at' => gmdate('Y-m-d'), 'source_sha256' => hash('sha256', $source), 'departments' => []];
$seen = [];
foreach ($departments as $key => $name) {
    if (! preg_match('/const\s+'.preg_quote($key, '/').'_municipios\s*=\s*\[(.*?)\];/s', $source, $match)) {
        throw new RuntimeException('Falta un departamento en la fuente: '.$name);
    }
    preg_match_all('/cod:\s*"(\d+)"\s*,\s*mpio:\s*"([^"<>]+)"/u', $match[1], $rows, PREG_SET_ORDER);
    if (! $rows) {
        throw new RuntimeException('No se encontraron municipios: '.$name);
    }
    $departmentCode = 'BO-'.str_pad((string) (count($result['departments']) + 1), 2, '0', STR_PAD_LEFT);
    $localities = [];
    foreach ($rows as $row) {
        if (isset($seen[$row[1]])) {
            throw new RuntimeException('Referencia duplicada en la fuente.');
        }
        $seen[$row[1]] = true;
        // El ordinal de la página no es un código geográfico oficial; se conserva solo como referencia de origen.
        $localities[] = ['code' => $departmentCode.'-INEWEB-'.str_pad($row[1], 3, '0', STR_PAD_LEFT), 'name' => html_entity_decode($row[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'), 'source_reference' => $row[1]];
    }
    $result['departments'][] = ['code' => $departmentCode, 'name' => $name, 'localities' => $localities];
}
file_put_contents($argv[2], json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
echo 'Extraídos '.count($seen)." municipios/TIOC en nueve departamentos.\n";
