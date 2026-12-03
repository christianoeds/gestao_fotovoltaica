<?php

/**
 * Controlador dos engenheiros (CRUD das tabelas "pessoa" + "engenheiro").
 *
 * URL: index.php?pagina=engenheiros&acao=...
 *   index     → lista os engenheiros
 *   criar     → mostra o formulário para cadastrar um engenheiro novo
 *   salvar    → recebe o formulário (POST) e grava o engenheiro novo
 *   editar    → mostra o formulário preenchido com um engenheiro existente (&id=...)
 *   atualizar → recebe o formulário de edição (POST) e grava as alterações (&id=...)
 *   excluir   → exclui um engenheiro (POST, &id=...)
 *
 * É o mesmo fluxo do ClienteControlador (UC03 = UC01 trocando o CPF/CNPJ pelo CREA).
 * O id usado nas URLs é o da tabela engenheiro (o mesmo de obra.engenheiro_id).
 */
class EngenheiroControlador extends Controlador
{
    /**
     * Lista os engenheiros, com filtro opcional pelo nome ou pelo CREA.
     * URL: index.php?pagina=engenheiros&busca=ana
     */
    public function index(): void
    {
        // is_string: ignora o que não for texto (ex.: busca[]=x).
        $busca = is_string($_GET['busca'] ?? null) ? trim($_GET['busca']) : '';

        $this->renderizar('engenheiros/index', [
            'titulo'      => 'Engenheiros',
            'engenheiros' => Engenheiro::listar($busca),
            'busca'       => $busca,
        ]);
    }

    /**
     * Mostra o formulário vazio para cadastrar um engenheiro novo.
     * O formulário envia os dados para a ação "salvar".
     */
    public function criar(): void
    {
        $this->renderizarFormulario('Novo engenheiro', [], null);
    }

    /**
     * Recebe o formulário de engenheiro novo e grava no banco
     * (pessoa + engenheiro, numa transação feita pelo modelo).
     *
     * Deu certo: volta para a listagem.
     * Deu erro: mostra o formulário de novo, com a mensagem e o que foi digitado.
     */
    public function salvar(): void
    {
        // Só aceita o envio do formulário (POST). Quem abrir pela URL vai para o formulário.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirecionar('index.php?pagina=engenheiros&acao=criar');
        }

        // 1. Lê os campos como texto (é o que volta para o formulário se der erro).
        $campos = $this->lerCampos();

        // 2. Valida (a mesma regra vale para o atualizar).
        $erro = $this->validar($campos);

        // 3. Sem erro de validação: converte e tenta gravar.
        if ($erro === null) {
            $dados = $this->converter($campos);

            try {
                Engenheiro::inserir($dados['pessoa'], $dados['crea']);
                $this->definirMensagem("Engenheiro {$dados['pessoa']['nome']} cadastrado com sucesso.");
                $this->redirecionar('index.php?pagina=engenheiros');
            } catch (mysqli_sql_exception $e) {
                $erro = $this->mensagemErroGravacao($e);
            }
        }

        // 4. Teve erro: mostra o formulário de novo, com o que o usuário digitou.
        $this->renderizarFormulario('Novo engenheiro', $campos, $erro);
    }

    /**
     * Mostra o formulário preenchido com os dados de um engenheiro existente.
     * URL: index.php?pagina=engenheiros&acao=editar&id=3
     *
     * Como o engenheiro tem 'id', o formulário envia para a ação "atualizar".
     */
    public function editar(): void
    {
        // (int): o id vem da URL como texto; vira número ("abc" ou ausente vira 0).
        $id = (int) ($_GET['id'] ?? 0);

        $engenheiro = Engenheiro::buscar($id);

        if ($engenheiro === null) {
            $this->definirMensagem('Engenheiro não encontrado.', 'erro');
            $this->redirecionar('index.php?pagina=engenheiros');
        }

        // O banco guarda o telefone só com números; no formulário ele aparece pontuado.
        // (O CREA não muda: ele já é guardado do jeito que é mostrado.)
        $engenheiro['telefone'] = self::formatarTelefone($engenheiro['telefone']);

        // O e-mail vazio vem do banco como null; no formulário vira texto vazio.
        $engenheiro['email'] = $engenheiro['email'] ?? '';

        $this->renderizarFormulario('Editar engenheiro', $engenheiro, null);
    }

    /**
     * Recebe o formulário de edição e grava as alterações do engenheiro.
     * URL: index.php?pagina=engenheiros&acao=atualizar&id=3 (POST)
     *
     * Se a pessoa também for cliente, nome, telefone, e-mail e endereço
     * mudam para os dois cadastros: é a mesma linha da tabela pessoa (RN12).
     */
    public function atualizar(): void
    {
        // O id vem na URL do formulário (action="...&acao=atualizar&id=3").
        $id = (int) ($_GET['id'] ?? 0);

        // Só aceita o envio do formulário (POST). Quem abrir pela URL vai para a edição.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirecionar("index.php?pagina=engenheiros&acao=editar&id=$id");
        }

        // O engenheiro precisa existir: o UPDATE de um id inexistente não dá erro,
        // só não muda nada, e o usuário veria um "atualizado" falso.
        $engenheiroAtual = Engenheiro::buscar($id);

        if ($engenheiroAtual === null) {
            $this->definirMensagem('Engenheiro não encontrado.', 'erro');
            $this->redirecionar('index.php?pagina=engenheiros');
        }

        // 1. Lê os campos como texto (igual ao salvar).
        $campos = $this->lerCampos();

        // 2. Valida com as mesmas regras do cadastro.
        $erro = $this->validar($campos);

        // 3. Sem erro de validação: converte e tenta gravar.
        if ($erro === null) {
            $dados = $this->converter($campos);

            try {
                Engenheiro::atualizar($id, $dados['pessoa'], $dados['crea']);
                $this->definirMensagem("Engenheiro {$dados['pessoa']['nome']} atualizado com sucesso.");
                $this->redirecionar('index.php?pagina=engenheiros');
            } catch (mysqli_sql_exception $e) {
                $erro = $this->mensagemErroGravacao($e);
            }
        }

        // 4. Teve erro: formulário de novo. O 'id' faz o formulário continuar
        // enviando para "atualizar" (sem ele, viraria um cadastro novo).
        // O 'ehCliente' não vem do formulário: é copiado do banco, para o
        // formulário continuar mostrando o aviso de que a pessoa também é cliente.
        $campos['id']        = $id;
        $campos['ehCliente'] = $engenheiroAtual['ehCliente'];
        $this->renderizarFormulario('Editar engenheiro', $campos, $erro);
    }

    /**
     * Exclui um engenheiro e volta para a listagem com o aviso do resultado.
     * URL: index.php?pagina=engenheiros&acao=excluir&id=3 (POST)
     *
     * Engenheiro responsável por obras não pode ser excluído (ON DELETE RESTRICT).
     * Se a pessoa também for cliente, ela continua no cadastro de clientes (RN12).
     */
    public function excluir(): void
    {
        $id = (int) ($_GET['id'] ?? 0);

        // Excluir altera dados: só por POST (um botão de formulário), nunca por um link.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirecionar('index.php?pagina=engenheiros');
        }

        // Busca antes para avisar se não existir e para usar o nome no aviso.
        $engenheiro = Engenheiro::buscar($id);

        if ($engenheiro === null) {
            $this->definirMensagem('Engenheiro não encontrado.', 'erro');
            $this->redirecionar('index.php?pagina=engenheiros');
        }

        $nome = $engenheiro['nome'];

        try {
            Engenheiro::excluir($id);

            $mensagem = "Engenheiro $nome excluído com sucesso.";

            // RN12: a pessoa continua existindo como cliente; avisa o usuário.
            if ($engenheiro['ehCliente']) {
                $mensagem .= ' Os dados continuam no cadastro de clientes.';
            }

            $this->definirMensagem($mensagem);
        } catch (mysqli_sql_exception $e) {
            // 1451 = a chave estrangeira fk_obra_engenheiro recusou:
            // o engenheiro é responsável por alguma obra.
            // Qualquer outro erro do banco segue para a página de erro.
            if ($e->getCode() !== 1451) {
                throw $e;
            }
            $this->definirMensagem(
                "O engenheiro $nome não pode ser excluído porque é responsável por obras.",
                'erro'
            );
        }

        // Nos dois casos (excluiu ou não), volta para a listagem, que mostra o aviso.
        $this->redirecionar('index.php?pagina=engenheiros');
    }

    // -------------------------------------------------------------------------
    // Funções de apoio (private: só esta classe usa)
    // -------------------------------------------------------------------------

    /**
     * Mostra o formulário de engenheiro, sempre com a lista de cidades (para o <select>).
     *
     * @param string      $titulo     título da página
     * @param array       $engenheiro valores dos campos (vazio ao cadastrar)
     * @param string|null $erro       mensagem de erro, ou null
     */
    private function renderizarFormulario(string $titulo, array $engenheiro, ?string $erro): void
    {
        $this->renderizar('engenheiros/formulario', [
            'titulo'     => $titulo,
            'engenheiro' => $engenheiro,
            'cidades'    => Cidade::listar(),
            'erro'       => $erro,
        ]);
    }

    /**
     * Lê os campos do formulário, como texto e sem os espaços das pontas.
     *
     * O CREA já sai em maiúsculas ("0412345601d-mg" → "0412345601D-MG"),
     * como a sigla das concessionárias: é assim que ele é gravado e mostrado,
     * e o formulário que volta com erro já mostra o texto corrigido.
     *
     * @return array textos com as chaves 'nome', 'crea', 'telefone', 'email',
     *               'logradouro', 'numero', 'bairro' e 'cidade_id'
     */
    private function lerCampos(): array
    {
        $campos = [];

        foreach (['nome', 'crea', 'telefone', 'email', 'logradouro', 'numero', 'bairro', 'cidade_id'] as $nome) {
            // is_string: ignora o que não for texto (ex.: alguém enviando nome[]=x).
            $campos[$nome] = is_string($_POST[$nome] ?? null) ? trim($_POST[$nome]) : '';
        }

        // mb_strtoupper: maiúsculas, inclusive em letras acentuadas.
        $campos['crea'] = mb_strtoupper($campos['crea']);

        return $campos;
    }

    /**
     * Confere os campos do formulário (usado no salvar e no atualizar).
     *
     * As regras repetem as da tabela (tamanhos das colunas e a chave estrangeira
     * da cidade). Os dados de pessoa seguem as mesmas regras do cadastro de clientes.
     *
     * @param array $campos os textos devolvidos por lerCampos()
     * @return string|null a mensagem do primeiro problema encontrado, ou null se estiver tudo certo
     */
    private function validar(array $campos): ?string
    {
        if ($campos['nome'] === '') {
            return 'Informe o nome do engenheiro.';
        }

        // mb_strlen conta letras. Os limites são os tamanhos das colunas.
        if (mb_strlen($campos['nome']) > 100) {
            return 'O nome pode ter no máximo 100 caracteres.';
        }

        // --- CREA (RN02: único; quem confere a repetição é o banco, com o 1062) ---
        if ($campos['crea'] === '') {
            return 'Informe o número do CREA.';
        }

        // Letras, números e os separadores usados nos registros ("0412345601D-MG", "MG-123456/D").
        // Espaços no meio não são aceitos: "0412 345" e "0412345" virariam dois CREAs "diferentes"
        // e a chave única não perceberia a repetição.
        if (!preg_match('/^[A-Z0-9.\/-]+$/', $campos['crea'])) {
            return 'O CREA deve ter só letras, números, ponto, traço ou barra (sem espaços).';
        }

        if (mb_strlen($campos['crea']) > 20) {
            return 'O CREA pode ter no máximo 20 caracteres.';
        }

        // --- Telefone: só números, com DDD (VARCHAR(11)) ---
        if ($campos['telefone'] === '') {
            return 'Informe o telefone.';
        }

        if (!preg_match('/^[\d()\s-]+$/', $campos['telefone'])) {
            return 'O telefone deve ter só números (parênteses, traço e espaço são aceitos).';
        }

        // DDD + número: 10 dígitos (fixo) ou 11 (celular).
        $digitos = self::somenteDigitos($campos['telefone']);

        if (strlen($digitos) !== 10 && strlen($digitos) !== 11) {
            return 'Informe o telefone com DDD (10 ou 11 dígitos).';
        }

        // --- E-mail: opcional; se for informado, precisa ser um e-mail válido ---
        if ($campos['email'] !== '') {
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
     * Transforma os textos (já validados) no formato que o modelo espera.
     *
     * @param array $campos os textos devolvidos por lerCampos(), já aprovados no validar()
     * @return array ['pessoa' => os 7 dados de pessoa, 'crea' => o CREA em maiúsculas]
     */
    private function converter(array $campos): array
    {
        return [
            'pessoa' => [
                'cidade_id'  => (int) $campos['cidade_id'],
                'nome'       => $campos['nome'],
                'telefone'   => self::somenteDigitos($campos['telefone']),
                // Campo vazio vira null: o banco grava NULL (o e-mail é opcional).
                'email'      => $campos['email'] === '' ? null : $campos['email'],
                'logradouro' => $campos['logradouro'],
                'numero'     => $campos['numero'],
                'bairro'     => $campos['bairro'],
            ],
            'crea' => $campos['crea'],
        ];
    }

    /**
     * Tira tudo o que não é dígito: "(37) 98111-0011" → "37981110011".
     *
     * @param string $texto texto digitado
     * @return string só os números
     */
    private static function somenteDigitos(string $texto): string
    {
        // \D = qualquer caractere que NÃO seja dígito.
        return preg_replace('/\D/', '', $texto);
    }

    /**
     * Põe a pontuação no telefone para mostrar no formulário.
     *   "37981110011" → "(37) 98111-0011"  (celular, 11 dígitos)
     *   "3733211234"  → "(37) 3321-1234"   (fixo, 10 dígitos)
     *
     * @param string $numeros telefone com DDD, só números
     * @return string o telefone pontuado (ou o próprio texto, se não tiver 10 nem 11 dígitos)
     */
    private static function formatarTelefone(string $numeros): string
    {
        // (\d{4,5}): de 4 a 5 dígitos, para servir ao fixo e ao celular.
        return preg_replace('/^(\d{2})(\d{4,5})(\d{4})$/', '($1) $2-$3', $numeros);
    }

    /**
     * Traduz o erro do banco ao gravar (inserir ou atualizar) para uma mensagem.
     *
     * A tabela engenheiro não tem CHECK, então não há o 4025 do cadastro de clientes.
     *
     * @param mysqli_sql_exception $e o erro lançado pelo mysqli
     * @return string a mensagem para mostrar no formulário
     */
    private function mensagemErroGravacao(mysqli_sql_exception $e): string
    {
        // 1062 = valor repetido numa chave única. A tabela engenheiro tem duas
        // (uk_engenheiro_crea e uk_engenheiro_pessoa); a mensagem do banco diz qual
        // recusou. Aqui só o CREA pode repetir, porque a pessoa é sempre nova.
        if ($e->getCode() === 1062 && str_contains($e->getMessage(), 'uk_engenheiro_crea')) {
            return 'Este CREA já pertence a outro engenheiro.';
        }

        // 1452 = a chave estrangeira recusou: a cidade não existe.
        if ($e->getCode() === 1452) {
            return 'A cidade escolhida não existe mais. Selecione outra.';
        }

        // Qualquer outro erro do banco segue para a página de erro.
        throw $e;
    }
}
