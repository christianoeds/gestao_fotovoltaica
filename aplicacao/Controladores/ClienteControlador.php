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
     */
    public function criar(): void
    {
        $this->renderizarFormulario('Novo cliente', [], null);
    }

    /**
     * Recebe o formulário de cliente novo e grava no banco
     * (pessoa + cliente, numa transação feita pelo modelo).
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
     * Mostra o formulário de cliente, sempre com a lista de cidades (para o <select>).
     *
     * @param string      $titulo  título da página
     * @param array       $cliente valores dos campos (vazio ao cadastrar)
     * @param string|null $erro    mensagem de erro, ou null
     */
    private function renderizarFormulario(string $titulo, array $cliente, ?string $erro): void
    {
        $this->renderizar('clientes/formulario', [
            'titulo'  => $titulo,
            'cliente' => $cliente,
            'cidades' => Cidade::listar(),
            'erro'    => $erro,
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
        // 1062 = valor repetido numa chave única. A tabela cliente tem duas
        // (uk_cliente_cpf_cnpj e uk_cliente_pessoa); a mensagem do banco diz qual
        // recusou. Aqui só o CPF/CNPJ pode repetir, porque a pessoa é sempre nova.
        if ($e->getCode() === 1062 && str_contains($e->getMessage(), 'uk_cliente_cpf_cnpj')) {
            return 'Este CPF/CNPJ já pertence a outro cliente.';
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
