<?php

/**
 * Funções de formatação usadas em mais de um lugar do sistema
 * (controladores e visões).
 *
 * O banco guarda telefone e CPF/CNPJ só com números; a tela mostra com a
 * pontuação de costume. Estas funções fazem as duas conversões.
 *
 * São "static": chamadas direto pela classe, sem criar objeto.
 * Uso:
 *   Formato::somenteDigitos('(37) 98111-0011');   // "37981110011"
 *   Formato::telefone('37981110011');             // "(37) 98111-0011"
 *   Formato::cpfCnpj('10433218100');              // "104.332.181-00"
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
}
