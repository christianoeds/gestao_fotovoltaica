<?php

/**
 * Funções de formatação usadas em mais de um lugar do sistema
 * (controladores e visões).
 *
 * O banco guarda telefone e CPF/CNPJ só com números; a tela mostra com a
 * pontuação de costume. Estas funções fazem as duas conversões.
 *
 * São "static": chamadas direto pela classe, sem criar objeto.
 * O mesmo vale para valores em reais (o banco usa ponto decimal: "1234.56";
 * a tela usa vírgula e ponto de milhar: "1.234,56") e para datas (o banco
 * usa "2026-06-01"; a tela, "01/06/2026").
 *
 * Uso:
 *   Formato::somenteDigitos('(37) 98111-0011');   // "37981110011"
 *   Formato::telefone('37981110011');             // "(37) 98111-0011"
 *   Formato::cpfCnpj('10433218100');              // "104.332.181-00"
 *   Formato::lerValor('1.234,56');                // "1234.56" (ou null, se não for um valor)
 *   Formato::valor('1234.5');                     // "1.234,50"
 *   Formato::data('2026-06-01');                  // "01/06/2026"
 */
class Formato
{
    /**
     * Tira tudo o que não é dígito: "104.332.181-00" → "10433218100".
     *
     * @param string $texto texto digitado
     * @return string só os números
     */
    public static function somenteDigitos(string $texto): string
    {
        // \D = qualquer caractere que NÃO seja dígito.
        return preg_replace('/\D/', '', $texto);
    }

    /**
     * Põe a pontuação no telefone.
     *   "37981110011" → "(37) 98111-0011"  (celular, 11 dígitos)
     *   "3733211234"  → "(37) 3321-1234"   (fixo, 10 dígitos)
     *
     * @param string $numeros telefone com DDD, só números
     * @return string o telefone pontuado (ou o próprio texto, se não tiver 10 nem 11 dígitos)
     */
    public static function telefone(string $numeros): string
    {
        // preg_replace com grupos: cada (\d...) guarda um pedaço, e $1, $2... os devolvem
        // na ordem, com a pontuação entre eles.
        // (\d{4,5}): de 4 a 5 dígitos, para servir ao fixo e ao celular.
        return preg_replace('/^(\d{2})(\d{4,5})(\d{4})$/', '($1) $2-$3', $numeros);
    }

    /**
     * Põe a pontuação no CPF ou no CNPJ.
     *   "10433218100"    → "104.332.181-00"      (CPF, 11 dígitos)
     *   "31034131000113" → "31.034.131/0001-13"  (CNPJ, 14 dígitos)
     *
     * @param string $numeros CPF ou CNPJ, só números
     * @return string o documento pontuado (ou o próprio texto, se não tiver 11 nem 14 dígitos)
     */
    public static function cpfCnpj(string $numeros): string
    {
        if (strlen($numeros) === 11) {
            return preg_replace('/^(\d{3})(\d{3})(\d{3})(\d{2})$/', '$1.$2.$3-$4', $numeros);
        }

        if (strlen($numeros) === 14) {
            return preg_replace('/^(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})$/', '$1.$2.$3/$4-$5', $numeros);
        }

        return $numeros;
    }

    /**
     * Converte um valor em reais digitado para o formato do banco (ponto decimal, sem milhar).
     *
     * Aceita:
     *   "850"         → "850"
     *   "1234,56"     → "1234.56"   (vírgula decimal, como no Brasil)
     *   "1.234,56"    → "1234.56"   (com ponto de milhar)
     *   "1234.56"     → "1234.56"   (ponto decimal, como vem do banco)
     *   "R$ 1.234,56" → "1234.56"   (o "R$" e os espaços são ignorados)
     *
     * Usado no preço dos equipamentos e no valor do contrato das obras.
     *
     * @param string $texto valor como foi digitado
     * @return string|null o valor com ponto decimal, ou null se o texto não for um valor
     */
    public static function lerValor(string $texto): ?string
    {
        // Tira o "R$" e os espaços que o usuário possa ter digitado.
        $texto = str_replace(['R$', ' '], '', $texto);

        // preg_match confere o texto contra um padrão (expressão regular):
        //   \d+ = um ou mais dígitos; \d{1,2} = um ou dois dígitos; (...)? = parte opcional.

        // Formato brasileiro: "1234,56" ou "1.234,56" (pontos separando os milhares).
        if (preg_match('/^\d+(,\d{1,2})?$/', $texto) || preg_match('/^\d{1,3}(\.\d{3})+(,\d{1,2})?$/', $texto)) {
            // Tira os pontos de milhar e troca a vírgula por ponto.
            return str_replace(['.', ','], ['', '.'], $texto);
        }

        // Ponto decimal: "1234.56" (é como o banco devolve os valores).
        if (preg_match('/^\d+\.\d{1,2}$/', $texto)) {
            return $texto;
        }

        return null;
    }

    /**
     * Põe um valor do banco no formato brasileiro, com 2 casas: "1234.5" → "1.234,50".
     * (Sem o "R$": quem mostra decide se ele aparece.)
     *
     * @param string|int|float $valor valor com ponto decimal, como o banco devolve
     * @return string o valor com vírgula decimal e ponto de milhar
     */
    public static function valor(string|int|float $valor): string
    {
        // number_format(valor, casas, separador decimal, separador de milhar)
        return number_format((float) $valor, 2, ',', '.');
    }

    /**
     * Põe uma data do banco no formato brasileiro: "2026-06-01" → "01/06/2026".
     *
     * @param string|null $data data no formato do banco (AAAA-MM-DD), ou null
     * @return string a data no formato DD/MM/AAAA, ou '' se for null
     */
    public static function data(?string $data): string
    {
        if ($data === null || $data === '') {
            return '';
        }

        // explode separa o texto nos "-": ['2026', '06', '01'] → ano, mês e dia.
        [$ano, $mes, $dia] = explode('-', $data);

        return "$dia/$mes/$ano";
    }
}
