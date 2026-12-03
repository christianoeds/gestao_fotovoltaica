<?php

/**
 * Base dos controladores de clientes e de engenheiros.
 *
 * Clientes e engenheiros são especializações de "pessoa" (RN12): os dois
 * formulários têm os mesmos 7 campos de pessoa (nome, telefone, e-mail,
 * logradouro, número, bairro e cidade) e só mudam em um campo próprio
 * (CPF/CNPJ no cliente, CREA no engenheiro).
 *
 * Esta classe guarda o que é igual nos dois, para cada regra existir num
 * lugar só:
 *   lerCamposPessoa()   → lê os 7 campos de pessoa do formulário;
 *   validarPessoa()     → confere esses campos;
 *   converterPessoa()   → monta o array $pessoa que os modelos esperam;
 *   mensagemErroCidade()→ traduz o 1452 (cidade que não existe).
 *
 * Herança em dois níveis:
 *   Controlador → PessoaControlador → ClienteControlador
 *                                   → EngenheiroControlador
 *
 * "abstract": não é usada sozinha (não tem rota). Os métodos são "protected":
 * só esta classe e as filhas podem chamá-los.
 */
abstract class PessoaControlador extends Controlador
{
    /** Nomes dos campos de pessoa no formulário (os mesmos das colunas da tabela pessoa). */
    private const CAMPOS_PESSOA = ['nome', 'telefone', 'email', 'logradouro', 'numero', 'bairro', 'cidade_id'];

    /**
     * Lê os campos de pessoa do formulário, como texto e sem os espaços das pontas.
     *
     * @return array textos com as chaves 'nome', 'telefone', 'email',
     *               'logradouro', 'numero', 'bairro' e 'cidade_id'
     */
    protected function lerCamposPessoa(): array
    {
        $campos = [];

        foreach (self::CAMPOS_PESSOA as $nome) {
            // is_string: ignora o que não for texto (ex.: alguém enviando nome[]=x).
            $campos[$nome] = is_string($_POST[$nome] ?? null) ? trim($_POST[$nome]) : '';
        }

        return $campos;
    }

    /**
     * Confere os campos de pessoa.
     *
     * As regras repetem as da tabela pessoa (tamanhos das colunas e a chave
     * estrangeira da cidade), para o usuário receber uma mensagem clara.
     *
     * @param array  $campos os textos lidos por lerCamposPessoa()
     * @param string $papel  'cliente' ou 'engenheiro', para a mensagem do nome
     * @return string|null a mensagem do primeiro problema encontrado, ou null se estiver tudo certo
     */
    protected function validarPessoa(array $campos, string $papel): ?string
    {
        if ($campos['nome'] === '') {
            return "Informe o nome do $papel.";
        }

        // mb_strlen conta letras. Os limites são os tamanhos das colunas.
        if (mb_strlen($campos['nome']) > 100) {
            return 'O nome pode ter no máximo 100 caracteres.';
        }

        // --- Telefone: só números, com DDD (VARCHAR(11)) ---
        if ($campos['telefone'] === '') {
            return 'Informe o telefone.';
        }

        // Aceita só números e a pontuação de costume. Sem esta conferência,
        // "37 9999-abcd" viraria "379999" sem o usuário perceber.
        if (!preg_match('/^[\d()\s-]+$/', $campos['telefone'])) {
            return 'O telefone deve ter só números (parênteses, traço e espaço são aceitos).';
        }

        // DDD + número: 10 dígitos (fixo, "3733211234") ou 11 (celular, "37988887777").
        $digitos = Formato::somenteDigitos($campos['telefone']);

        if (strlen($digitos) !== 10 && strlen($digitos) !== 11) {
            return 'Informe o telefone com DDD (10 ou 11 dígitos).';
        }

        // --- E-mail: opcional; se for informado, precisa ser um e-mail válido ---
        if ($campos['email'] !== '') {
            // FILTER_VALIDATE_EMAIL: devolve false se não tiver o formato nome@dominio.
            if (filter_var($campos['email'], FILTER_VALIDATE_EMAIL) === false) {
                return 'E-mail inválido.';
            }

            if (mb_strlen($campos['email']) > 100) {
                return 'O e-mail pode ter no máximo 100 caracteres.';
            }
        }

        // --- Endereço ---
        if ($campos['logradouro'] === '') {
            return 'Informe o logradouro (rua, avenida...).';
        }

        if (mb_strlen($campos['logradouro']) > 100) {
            return 'O logradouro pode ter no máximo 100 caracteres.';
        }

        // O número é texto: aceita "S/N" ou "120-A".
        if ($campos['numero'] === '') {
            return 'Informe o número do endereço (ou S/N).';
        }

        if (mb_strlen($campos['numero']) > 10) {
            return 'O número pode ter no máximo 10 caracteres.';
        }

        if ($campos['bairro'] === '') {
            return 'Informe o bairro.';
        }

        if (mb_strlen($campos['bairro']) > 60) {
            return 'O bairro pode ter no máximo 60 caracteres.';
        }

        // A cidade precisa existir (é o que a chave estrangeira exige).
        $cidadeId = filter_var($campos['cidade_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($cidadeId === false || Cidade::buscar($cidadeId) === null) {
            return 'Selecione uma cidade.';
        }

        return null;
    }

    /**
     * Monta o array $pessoa que Cliente::inserir/atualizar e
     * Engenheiro::inserir/atualizar esperam.
     *
     * @param array $campos os textos já aprovados no validarPessoa()
     * @return array as chaves 'cidade_id' (int), 'nome', 'telefone' (só números),
     *               'email' (texto ou null), 'logradouro', 'numero' e 'bairro'
     */
    protected function converterPessoa(array $campos): array
    {
        return [
            'cidade_id'  => (int) $campos['cidade_id'],
            'nome'       => $campos['nome'],
            'telefone'   => Formato::somenteDigitos($campos['telefone']),
            // Campo vazio vira null: o banco grava NULL (o e-mail é opcional).
            'email'      => $campos['email'] === '' ? null : $campos['email'],
            'logradouro' => $campos['logradouro'],
            'numero'     => $campos['numero'],
            'bairro'     => $campos['bairro'],
        ];
    }

    /**
     * Prepara os dados de pessoa vindos do banco para o formulário de edição:
     * o telefone pontuado e o e-mail null como texto vazio.
     *
     * @param array $registro o cliente ou engenheiro devolvido pelo buscar() do modelo
     * @return array o mesmo registro, pronto para o formulário
     */
    protected function prepararPessoaParaFormulario(array $registro): array
    {
        $registro['telefone'] = Formato::telefone($registro['telefone']);
        $registro['email']    = $registro['email'] ?? '';

        return $registro;
    }

    /**
     * Traduz o erro 1452 ao gravar: a chave estrangeira fk_pessoa_cidade recusou,
     * porque a cidade não existe (foi excluída entre a validação e a gravação).
     *
     * @param mysqli_sql_exception $e o erro lançado pelo mysqli
     * @return string|null a mensagem, ou null se o erro for outro
     */
    protected function mensagemErroCidade(mysqli_sql_exception $e): ?string
    {
        if ($e->getCode() === 1452) {
            return 'A cidade escolhida não existe mais. Selecione outra.';
        }

        return null;
    }
}
