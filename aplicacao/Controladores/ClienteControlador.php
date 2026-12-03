<?php

/**
 * Controlador dos clientes (CRUD das tabelas "pessoa" + "cliente").
 *
 * URL: index.php?pagina=clientes&acao=...
 *   index     → lista os clientes
 *   criar     → mostra o formulário para cadastrar um cliente novo
 *   salvar    → recebe o formulário (POST) e grava o cliente novo
 *   editar    → mostra o formulário preenchido com um cliente existente (&id=...)
 *   atualizar → recebe o formulário de edição (POST) e grava as alterações (&id=...)
 *   excluir   → exclui um cliente (POST, &id=...)
 *
 * O id usado nas URLs é o da tabela cliente (o mesmo de obra.cliente_id),
 * não o da pessoa. Quem sabe gravar nas duas tabelas é o modelo Cliente.
 *
 * Herda de PessoaControlador, que cuida dos campos de pessoa (nome, telefone,
 * e-mail, endereço e cidade). Aqui fica só o que é do cliente: o CPF/CNPJ.
 * CPF/CNPJ e telefone podem ser digitados com ou sem pontuação:
 * "104.332.181-00" e "10433218100" valem o mesmo; o banco guarda só os números.
 */
class ClienteControlador extends PessoaControlador
{
    /**
     * Lista os clientes, com filtro opcional pelo nome ou pelo CPF/CNPJ.
     * URL: index.php?pagina=clientes&busca=maria
     */
    public function index(): void
    {
        // is_string: ignora o que não for texto (ex.: busca[]=x).
        $busca = is_string($_GET['busca'] ?? null) ? trim($_GET['busca']) : '';

        $this->renderizar('clientes/index', [
            'titulo'   => 'Clientes',
            'clientes' => Cliente::listar($busca),
            'busca'    => $busca,
        ]);
    }

    /**
     * Mostra o formulário vazio para cadastrar um cliente novo.
     * O formulário envia os dados para a ação "salvar".
     *
     * O cadastro tem duas formas (duas abas no formulário):
     *   index.php?pagina=clientes&acao=criar                   → pessoa nova (todos os campos)
     *   index.php?pagina=clientes&acao=criar&origem=engenheiro → aproveitar um engenheiro
     *                                                            já cadastrado (RN12)
     */
    public function criar(): void
    {
        $this->renderizarFormulario('Novo cliente', [], null, $this->lerOrigem($_GET));
    }

    /**
     * Recebe o formulário de cliente novo e grava no banco.
     *
     * Pessoa nova: grava pessoa + cliente, numa transação feita pelo modelo.
     * Engenheiro já cadastrado: só cria a linha de cliente (salvarDeEngenheiro).
     *
     * Deu certo: volta para a listagem.
     * Deu erro: mostra o formulário de novo, com a mensagem e o que foi digitado.
     */
    public function salvar(): void
    {
        // Só aceita o envio do formulário (POST). Quem abrir pela URL vai para o formulário.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirecionar('index.php?pagina=clientes&acao=criar');
        }

        // A aba "Engenheiro já cadastrado" envia um campo escondido origem=engenheiro.
        if ($this->lerOrigem($_POST) === 'engenheiro') {
            $this->salvarDeEngenheiro();
            return;
        }

        // 1. Lê os campos como texto (é o que volta para o formulário se der erro).
        $campos = $this->lerCampos();

        // 2. Valida (a mesma regra vale para o atualizar).
        $erro = $this->validar($campos);

        // 3. Sem erro de validação: converte e tenta gravar.
        if ($erro === null) {
            $pessoa = $this->converterPessoa($campos);

            try {
                Cliente::inserir($pessoa, Formato::somenteDigitos($campos['cpfCnpj']));
                $this->definirMensagem("Cliente {$pessoa['nome']} cadastrado com sucesso.");
                $this->redirecionar('index.php?pagina=clientes');
            } catch (mysqli_sql_exception $e) {
                $erro = $this->mensagemErroGravacao($e);
            }
        }

        // 4. Teve erro: mostra o formulário de novo, com o que o usuário digitou.
        $this->renderizarFormulario('Novo cliente', $campos, $erro);
    }

    /**
     * Mostra o formulário preenchido com os dados de um cliente existente.
     * URL: index.php?pagina=clientes&acao=editar&id=3
     *
     * Como o cliente tem 'id', o formulário envia para a ação "atualizar".
     */
    public function editar(): void
    {
        // (int): o id vem da URL como texto; vira número ("abc" ou ausente vira 0).
        $id = (int) ($_GET['id'] ?? 0);

        $cliente = Cliente::buscar($id);

        if ($cliente === null) {
            $this->definirMensagem('Cliente não encontrado.', 'erro');
            $this->redirecionar('index.php?pagina=clientes');
        }

        // Telefone pontuado e e-mail null como texto vazio (igual ao engenheiro)...
        $cliente = $this->prepararPessoaParaFormulario($cliente);

        // ...e o CPF/CNPJ pontuado, mais fácil de conferir: "10433218100" → "104.332.181-00".
        $cliente['cpfCnpj'] = Formato::cpfCnpj($cliente['cpfCnpj']);

        $this->renderizarFormulario('Editar cliente', $cliente, null);
    }

    /**
     * Recebe o formulário de edição e grava as alterações do cliente.
     * URL: index.php?pagina=clientes&acao=atualizar&id=3 (POST)
     *
     * Se a pessoa também for engenheiro, nome, telefone, e-mail e endereço
     * mudam para os dois cadastros: é a mesma linha da tabela pessoa (RN12).
     */
    public function atualizar(): void
    {
        // O id vem na URL do formulário (action="...&acao=atualizar&id=3").
        $id = (int) ($_GET['id'] ?? 0);

        // Só aceita o envio do formulário (POST). Quem abrir pela URL vai para a edição.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirecionar("index.php?pagina=clientes&acao=editar&id=$id");
        }

        // O cliente precisa existir: o UPDATE de um id inexistente não dá erro,
        // só não muda nada, e o usuário veria um "atualizado" falso.
        $clienteAtual = Cliente::buscar($id);

        if ($clienteAtual === null) {
            $this->definirMensagem('Cliente não encontrado.', 'erro');
            $this->redirecionar('index.php?pagina=clientes');
        }

        // 1. Lê os campos como texto (igual ao salvar).
        $campos = $this->lerCampos();

        // 2. Valida com as mesmas regras do cadastro.
        $erro = $this->validar($campos);

        // 3. Sem erro de validação: converte e tenta gravar.
        if ($erro === null) {
            $pessoa = $this->converterPessoa($campos);

            try {
                Cliente::atualizar($id, $pessoa, Formato::somenteDigitos($campos['cpfCnpj']));
                $this->definirMensagem("Cliente {$pessoa['nome']} atualizado com sucesso.");
                $this->redirecionar('index.php?pagina=clientes');
            } catch (mysqli_sql_exception $e) {
                $erro = $this->mensagemErroGravacao($e);
            }
        }

        // 4. Teve erro: formulário de novo. O 'id' faz o formulário continuar
        // enviando para "atualizar" (sem ele, viraria um cadastro novo).
        // O 'ehEngenheiro' não vem do formulário: é copiado do banco, para o
        // formulário continuar mostrando o aviso de que a pessoa também é engenheiro.
        $campos['id']           = $id;
        $campos['ehEngenheiro'] = $clienteAtual['ehEngenheiro'];
        $this->renderizarFormulario('Editar cliente', $campos, $erro);
    }

    /**
     * Exclui um cliente e volta para a listagem com o aviso do resultado.
     * URL: index.php?pagina=clientes&acao=excluir&id=3 (POST)
     *
     * Cliente com obras não pode ser excluído (RN03). Se a pessoa também for
     * engenheiro, ela continua no cadastro de engenheiros (RN12): o modelo
     * só apaga a linha de pessoa quando ela não tem mais nenhum papel.
     */
    public function excluir(): void
    {
        $id = (int) ($_GET['id'] ?? 0);

        // Excluir altera dados: só por POST (um botão de formulário), nunca por um link.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirecionar('index.php?pagina=clientes');
        }

        // Busca antes para avisar se não existir e para usar o nome no aviso.
        $cliente = Cliente::buscar($id);

        if ($cliente === null) {
            $this->definirMensagem('Cliente não encontrado.', 'erro');
            $this->redirecionar('index.php?pagina=clientes');
        }

        $nome = $cliente['nome'];

        try {
            Cliente::excluir($id);

            $mensagem = "Cliente $nome excluído com sucesso.";

            // RN12: a pessoa continua existindo como engenheiro; avisa o usuário.
            if ($cliente['ehEngenheiro']) {
                $mensagem .= ' Os dados continuam no cadastro de engenheiros.';
            }

            $this->definirMensagem($mensagem);
        } catch (mysqli_sql_exception $e) {
            // 1451 = a chave estrangeira fk_obra_cliente recusou: o cliente tem obras.
            // Qualquer outro erro do banco segue para a página de erro.
            if ($e->getCode() !== 1451) {
                throw $e;
            }
            $this->definirMensagem(
                "O cliente $nome não pode ser excluído porque tem obras cadastradas.",
                'erro'
            );
        }

        // Nos dois casos (excluiu ou não), volta para a listagem, que mostra o aviso.
        $this->redirecionar('index.php?pagina=clientes');
    }

    // -------------------------------------------------------------------------
    // Funções de apoio (private: só esta classe usa)
    // As de pessoa (lerCamposPessoa, validarPessoa...) vêm do PessoaControlador.
    // -------------------------------------------------------------------------

    /**
     * Cadastra como cliente um engenheiro que já existe (RN12, UC01 passo 2).
     *
     * Os dados de pessoa (nome, telefone, endereço...) já estão no banco: o
     * formulário só envia qual engenheiro foi escolhido (pessoa_id) e o CPF.
     * O modelo cria apenas a linha da tabela cliente (Cliente::inserirDePessoa).
     */
    private function salvarDeEngenheiro(): void
    {
        // 1. Lê os dois campos como texto (é o que volta para o formulário se der erro).
        $campos = [];

        foreach (['pessoa_id', 'cpfCnpj'] as $nome) {
            $campos[$nome] = is_string($_POST[$nome] ?? null) ? trim($_POST[$nome]) : '';
        }

        // 2. Valida: o engenheiro precisa estar na lista dos que ainda não são clientes.
        $engenheiro = $this->buscarEngenheiroDisponivel($campos['pessoa_id']);

        if ($engenheiro === null) {
            $erro = 'Selecione um engenheiro da lista.';
        } else {
            $erro = $this->validarCpfDeEngenheiro($campos['cpfCnpj']);
        }

        // 3. Sem erro de validação: tenta gravar.
        if ($erro === null) {
            try {
                Cliente::inserirDePessoa(
                    (int) $engenheiro['pessoa_id'],
                    Formato::somenteDigitos($campos['cpfCnpj'])
                );
                $this->definirMensagem(
                    "Cliente {$engenheiro['nome']} cadastrado com sucesso, com os dados do cadastro de engenheiros."
                );
                $this->redirecionar('index.php?pagina=clientes');
            } catch (mysqli_sql_exception $e) {
                // 1452 aqui = a PESSOA não existe mais (o engenheiro foi excluído
                // entre a validação e a gravação). Os outros erros são os do cadastro normal.
                $erro = $e->getCode() === 1452
                    ? 'O engenheiro escolhido não existe mais. Selecione outro.'
                    : $this->mensagemErroGravacao($e);
            }
        }

        // 4. Teve erro: formulário de novo, na mesma aba, com o que foi escolhido.
        $this->renderizarFormulario('Novo cliente', $campos, $erro, 'engenheiro');
    }

    /**
     * Procura, entre os engenheiros que ainda não são clientes, o da pessoa escolhida.
     *
     * Usa a mesma lista do <select> (Engenheiro::listarSemCliente): assim recusa
     * tanto um id inventado quanto um engenheiro que já é cliente.
     *
     * @param string $pessoaId o pessoa_id enviado pelo formulário (texto)
     * @return array|null o engenheiro (chaves do Engenheiro::listar()), ou null se não estiver na lista
     */
    private function buscarEngenheiroDisponivel(string $pessoaId): ?array
    {
        $pessoaId = filter_var($pessoaId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($pessoaId === false) {
            return null;
        }

        foreach (Engenheiro::listarSemCliente() as $engenheiro) {
            // (int): conforme a configuração, o mysqli devolve números como texto ("18").
            if ((int) $engenheiro['pessoa_id'] === $pessoaId) {
                return $engenheiro;
            }
        }

        return null;
    }

    /**
     * Confere o documento de um engenheiro que vira cliente: precisa ser CPF.
     *
     * Engenheiro é pessoa física (tem CREA), então o documento dos dados de pessoa
     * dele só pode ser um CPF (11 dígitos), nunca um CNPJ.
     *
     * @param string $cpf o documento como foi digitado
     * @return string|null a mensagem do problema, ou null se estiver certo
     */
    private function validarCpfDeEngenheiro(string $cpf): ?string
    {
        // Primeiro as regras de qualquer CPF/CNPJ (vazio, letras, 11 ou 14 dígitos)...
        $erro = $this->validarCpfCnpj($cpf);

        if ($erro !== null) {
            return $erro;
        }

        // ...depois a regra extra: só CPF.
        if (strlen(Formato::somenteDigitos($cpf)) !== 11) {
            return 'Engenheiro é pessoa física: informe o CPF (11 dígitos), não um CNPJ.';
        }

        return null;
    }

    /**
     * Lê a forma de cadastro (a aba do formulário): 'engenheiro' ou 'nova'.
     * Qualquer outro valor vira 'nova'.
     *
     * @param array $dados $_GET (ao abrir o formulário) ou $_POST (ao salvar)
     * @return string 'engenheiro' ou 'nova'
     */
    private function lerOrigem(array $dados): string
    {
        return ($dados['origem'] ?? '') === 'engenheiro' ? 'engenheiro' : 'nova';
    }

    /**
     * Mostra o formulário de cliente, sempre com a lista de cidades (para o <select>).
     *
     * @param string      $titulo  título da página
     * @param array       $cliente valores dos campos (vazio ao cadastrar)
     * @param string|null $erro    mensagem de erro, ou null
     * @param string      $origem  aba do cadastro: 'nova' (pessoa nova) ou 'engenheiro'
     *                             (aproveitar um engenheiro); na edição é sempre 'nova'
     */
    private function renderizarFormulario(string $titulo, array $cliente, ?string $erro, string $origem = 'nova'): void
    {
        $this->renderizar('clientes/formulario', [
            'titulo'      => $titulo,
            'cliente'     => $cliente,
            'cidades'     => Cidade::listar(),
            'erro'        => $erro,
            'origem'      => $origem,
            // A lista do <select> da aba "Engenheiro já cadastrado".
            // Só é consultada nessa aba; nas outras telas vai vazia.
            'engenheiros' => $origem === 'engenheiro' ? Engenheiro::listarSemCliente() : [],
        ]);
    }

    /**
     * Lê o formulário: os campos de pessoa (PessoaControlador) mais o CPF/CNPJ.
     *
     * @return array textos com as chaves dos campos de pessoa e 'cpfCnpj'
     */
    private function lerCampos(): array
    {
        $campos = $this->lerCamposPessoa();

        $campos['cpfCnpj'] = is_string($_POST['cpfCnpj'] ?? null) ? trim($_POST['cpfCnpj']) : '';

        return $campos;
    }

    /**
     * Confere o formulário: primeiro os campos de pessoa, depois o CPF/CNPJ.
     *
     * O operador ?? devolve o primeiro valor que não é null: se validarPessoa()
     * achar um problema, é a mensagem dele; se não (null), vale a do CPF/CNPJ.
     *
     * @param array $campos os textos devolvidos por lerCampos()
     * @return string|null a mensagem do primeiro problema encontrado, ou null se estiver tudo certo
     */
    private function validar(array $campos): ?string
    {
        return $this->validarPessoa($campos, 'cliente')
            ?? $this->validarCpfCnpj($campos['cpfCnpj']);
    }

    /**
     * Confere o CPF/CNPJ (RN01).
     *
     * @param string $cpfCnpj o documento como foi digitado
     * @return string|null a mensagem do problema, ou null se estiver certo
     */
    private function validarCpfCnpj(string $cpfCnpj): ?string
    {
        if ($cpfCnpj === '') {
            return 'Informe o CPF ou o CNPJ.';
        }

        // Aceita só números e a pontuação de costume (ponto, traço, barra e espaço).
        // Sem esta conferência, "1234567890a1" viraria "12345678901" sem o usuário perceber.
        if (!preg_match('/^[\d.\/\s-]+$/', $cpfCnpj)) {
            return 'O CPF/CNPJ deve ter só números (pontos, traços e barra são aceitos).';
        }

        // O mesmo CHECK do banco: 11 dígitos (CPF) ou 14 dígitos (CNPJ).
        $digitos = Formato::somenteDigitos($cpfCnpj);

        if (strlen($digitos) !== 11 && strlen($digitos) !== 14) {
            return 'O CPF deve ter 11 dígitos e o CNPJ, 14.';
        }

        return null;
    }

    /**
     * Traduz o erro do banco ao gravar (inserir ou atualizar) para uma mensagem.
     *
     * @param mysqli_sql_exception $e o erro lançado pelo mysqli
     * @return string a mensagem para mostrar no formulário
     */
    private function mensagemErroGravacao(mysqli_sql_exception $e): string
    {
        // 1062 = valor repetido numa chave única. A tabela cliente tem duas;
        // a mensagem do banco diz qual recusou.
        if ($e->getCode() === 1062 && str_contains($e->getMessage(), 'uk_cliente_cpf_cnpj')) {
            return 'Este CPF/CNPJ já pertence a outro cliente.';
        }

        // uk_cliente_pessoa: só acontece ao aproveitar um engenheiro, se ele tiver
        // virado cliente entre a abertura do formulário e o envio (ex.: outra aba).
        if ($e->getCode() === 1062 && str_contains($e->getMessage(), 'uk_cliente_pessoa')) {
            return 'Este engenheiro já está cadastrado como cliente.';
        }

        // 4025 = o CHECK ck_cliente_cpf_cnpj recusou o valor.
        if ($e->getCode() === 4025) {
            return 'Algum valor está fora das regras do cadastro. Confira os campos.';
        }

        // 1452 (cidade que não existe) é igual ao do engenheiro: vem do PessoaControlador.
        // Qualquer outro erro do banco segue para a página de erro.
        $mensagem = $this->mensagemErroCidade($e);

        if ($mensagem === null) {
            throw $e;
        }

        return $mensagem;
    }
}
