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
 *
 * Herda de PessoaControlador, que cuida dos campos de pessoa (nome, telefone,
 * e-mail, endereço e cidade). Aqui fica só o que é do engenheiro: o CREA.
 */
class EngenheiroControlador extends PessoaControlador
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
     *
     * O cadastro tem duas formas (duas abas no formulário), como o de clientes:
     *   index.php?pagina=engenheiros&acao=criar                → pessoa nova (todos os campos)
     *   index.php?pagina=engenheiros&acao=criar&origem=cliente → aproveitar um cliente
     *                                                            já cadastrado (RN12)
     */
    public function criar(): void
    {
        $this->renderizarFormulario('Novo engenheiro', [], null, $this->lerOrigem($_GET, 'cliente'));
    }

    /**
     * Recebe o formulário de engenheiro novo e grava no banco.
     *
     * Pessoa nova: grava pessoa + engenheiro, numa transação feita pelo modelo.
     * Cliente já cadastrado: só cria a linha de engenheiro (salvarDeCliente).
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

        // A aba "Cliente já cadastrado" envia um campo escondido origem=cliente.
        if ($this->lerOrigem($_POST, 'cliente') === 'cliente') {
            $this->salvarDeCliente();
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
                Engenheiro::inserir($pessoa, $campos['crea']);
                $this->definirMensagem("Engenheiro {$pessoa['nome']} cadastrado com sucesso.");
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

        // Telefone pontuado e e-mail null como texto vazio (igual ao cliente).
        // O CREA não muda: ele já é guardado do jeito que é mostrado.
        $engenheiro = $this->prepararPessoaParaFormulario($engenheiro);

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
            $pessoa = $this->converterPessoa($campos);

            try {
                Engenheiro::atualizar($id, $pessoa, $campos['crea']);
                $this->definirMensagem("Engenheiro {$pessoa['nome']} atualizado com sucesso.");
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
    // As de pessoa (lerCamposPessoa, validarPessoa, lerOrigem...) vêm do PessoaControlador.
    // -------------------------------------------------------------------------

    /**
     * Cadastra como engenheiro um cliente que já existe (RN12).
     *
     * Os dados de pessoa (nome, telefone, endereço...) já estão no banco: o
     * formulário só envia qual cliente foi escolhido (pessoa_id) e o CREA.
     * O modelo cria apenas a linha da tabela engenheiro (Engenheiro::inserirDePessoa).
     */
    private function salvarDeCliente(): void
    {
        // 1. Lê os dois campos como texto (é o que volta para o formulário se der erro).
        // O CREA já sai em maiúsculas, como no cadastro normal.
        $campos         = $this->lerTextos(['pessoa_id', 'crea']);
        $campos['crea'] = mb_strtoupper($campos['crea']);

        // 2. Valida: o cliente precisa estar na lista dos que ainda não são engenheiros
        //    (a mesma lista do <select>: só pessoas físicas, Cliente::listarSemEngenheiro).
        $cliente = $this->buscarPessoaNaLista($campos['pessoa_id'], Cliente::listarSemEngenheiro());

        if ($cliente === null) {
            $erro = 'Selecione um cliente da lista.';
        } else {
            $erro = $this->validarCrea($campos['crea']);
        }

        // 3. Sem erro de validação: tenta gravar.
        if ($erro === null) {
            try {
                Engenheiro::inserirDePessoa((int) $cliente['pessoa_id'], $campos['crea']);
                $this->definirMensagem(
                    "Engenheiro {$cliente['nome']} cadastrado com sucesso, com os dados do cadastro de clientes."
                );
                $this->redirecionar('index.php?pagina=engenheiros');
            } catch (mysqli_sql_exception $e) {
                // 1452 aqui = a PESSOA não existe mais (o cliente foi excluído
                // entre a validação e a gravação). Os outros erros são os do cadastro normal.
                $erro = $e->getCode() === 1452
                    ? 'O cliente escolhido não existe mais. Selecione outro.'
                    : $this->mensagemErroGravacao($e);
            }
        }

        // 4. Teve erro: formulário de novo, na mesma aba, com o que foi escolhido.
        $this->renderizarFormulario('Novo engenheiro', $campos, $erro, 'cliente');
    }

    /**
     * Mostra o formulário de engenheiro, sempre com a lista de cidades (para o <select>).
     *
     * @param string      $titulo     título da página
     * @param array       $engenheiro valores dos campos (vazio ao cadastrar)
     * @param string|null $erro       mensagem de erro, ou null
     * @param string      $origem     aba do cadastro: 'nova' (pessoa nova) ou 'cliente'
     *                                (aproveitar um cliente); na edição é sempre 'nova'
     */
    private function renderizarFormulario(string $titulo, array $engenheiro, ?string $erro, string $origem = 'nova'): void
    {
        $this->renderizar('engenheiros/formulario', [
            'titulo'     => $titulo,
            'engenheiro' => $engenheiro,
            'cidades'    => Cidade::listar(),
            'erro'       => $erro,
            'origem'     => $origem,
            // A lista do <select> da aba "Cliente já cadastrado".
            // Só é consultada nessa aba; nas outras telas vai vazia.
            'clientes'   => $origem === 'cliente' ? Cliente::listarSemEngenheiro() : [],
        ]);
    }

    /**
     * Lê o formulário: os campos de pessoa (PessoaControlador) mais o CREA.
     *
     * O CREA já sai em maiúsculas ("0412345601d-mg" → "0412345601D-MG"),
     * como a sigla das concessionárias: é assim que ele é gravado e mostrado,
     * e o formulário que volta com erro já mostra o texto corrigido.
     *
     * @return array textos com as chaves dos campos de pessoa e 'crea'
     */
    private function lerCampos(): array
    {
        $campos = $this->lerCamposPessoa();

        $crea = is_string($_POST['crea'] ?? null) ? trim($_POST['crea']) : '';

        // mb_strtoupper: maiúsculas, inclusive em letras acentuadas.
        $campos['crea'] = mb_strtoupper($crea);

        return $campos;
    }

    /**
     * Confere o formulário: primeiro os campos de pessoa, depois o CREA.
     *
     * O operador ?? devolve o primeiro valor que não é null: se validarPessoa()
     * achar um problema, é a mensagem dele; se não (null), vale a do CREA.
     *
     * @param array $campos os textos devolvidos por lerCampos()
     * @return string|null a mensagem do primeiro problema encontrado, ou null se estiver tudo certo
     */
    private function validar(array $campos): ?string
    {
        return $this->validarPessoa($campos, 'engenheiro')
            ?? $this->validarCrea($campos['crea']);
    }

    /**
     * Confere o CREA (RN02: único; quem confere a repetição é o banco, com o 1062).
     *
     * @param string $crea o CREA já em maiúsculas
     * @return string|null a mensagem do problema, ou null se estiver certo
     */
    private function validarCrea(string $crea): ?string
    {
        if ($crea === '') {
            return 'Informe o número do CREA.';
        }

        // Letras, números e os separadores usados nos registros ("0412345601D-MG", "MG-123456/D").
        // Espaços no meio não são aceitos: "0412 345" e "0412345" virariam dois CREAs "diferentes"
        // e a chave única não perceberia a repetição.
        if (!preg_match('/^[A-Z0-9.\/-]+$/', $crea)) {
            return 'O CREA deve ter só letras, números, ponto, traço ou barra (sem espaços).';
        }

        if (mb_strlen($crea) > 20) {
            return 'O CREA pode ter no máximo 20 caracteres.';
        }

        return null;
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
        // 1062 = valor repetido numa chave única. A tabela engenheiro tem duas;
        // a mensagem do banco diz qual recusou.
        if ($e->getCode() === 1062 && str_contains($e->getMessage(), 'uk_engenheiro_crea')) {
            return 'Este CREA já pertence a outro engenheiro.';
        }

        // uk_engenheiro_pessoa: só acontece ao aproveitar um cliente, se ele tiver
        // virado engenheiro entre a abertura do formulário e o envio (ex.: outra aba).
        if ($e->getCode() === 1062 && str_contains($e->getMessage(), 'uk_engenheiro_pessoa')) {
            return 'Este cliente já está cadastrado como engenheiro.';
        }

        // 1452 (cidade que não existe) é igual ao do cliente: vem do PessoaControlador.
        // Qualquer outro erro do banco segue para a página de erro.
        $mensagem = $this->mensagemErroCidade($e);

        if ($mensagem === null) {
            throw $e;
        }

        return $mensagem;
    }
}
