<?php

/**
 * Controlador das cidades (CRUD da tabela "cidade").
 *
 * URL: index.php?pagina=cidades&acao=...
 *   index     → lista as cidades
 *   criar     → mostra o formulário para cadastrar uma cidade nova
 *   salvar    → recebe o formulário (POST) e grava a cidade nova
 *   editar    → mostra o formulário preenchido com uma cidade existente (&id=...)
 *   atualizar → recebe o formulário de edição (POST) e grava as alterações (&id=...)
 *   excluir   → exclui uma cidade (POST, &id=...)
 */
class CidadeControlador extends Controlador
{
    /**
     * Lista as cidades, com filtro opcional pelo nome.
     * URL: index.php?pagina=cidades&busca=sao
     */
    public function index(): void
    {
        // 1. Lê o texto da busca, que vem na URL (formulário GET).
        // is_string: ignora o que não for texto (ex.: busca[]=x).
        $busca = is_string($_GET['busca'] ?? null) ? trim($_GET['busca']) : '';

        // 2. Pede os dados ao modelo (busca vazia traz todas).
        $cidades = Cidade::listar($busca);

        // 3. Entrega os dados para a visão mostrar.
        // A busca volta para a visão para o campo continuar preenchido.
        $this->renderizar('cidades/index', [
            'titulo'  => 'Cidades',
            'cidades' => $cidades,
            'busca'   => $busca,
        ]);
    }

    /**
     * Mostra o formulário vazio para cadastrar uma cidade nova.
     * O formulário envia os dados para a ação "salvar".
     */
    public function criar(): void
    {
        $this->renderizar('cidades/formulario', [
            'titulo' => 'Nova cidade',
            'cidade' => [],
            'erro'   => null,
        ]);
    }

    /**
     * Recebe o formulário de cidade nova e grava no banco.
     *
     * Deu certo: volta para a listagem.
     * Deu erro: mostra o formulário de novo, com a mensagem e o que foi digitado.
     */
    public function salvar(): void
    {
        // Só aceita o envio do formulário (POST). Quem abrir pela URL vai para o formulário.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirecionar('index.php?pagina=cidades&acao=criar');
        }

        // 1. Lê os campos e tira os espaços das pontas.
        // is_string: ignora o que não for texto (ex.: alguém enviando nome[]=x).
        $nome = is_string($_POST['nome'] ?? null) ? trim($_POST['nome']) : '';
        $uf   = is_string($_POST['uf'] ?? null) ? trim($_POST['uf']) : '';

        // 2. Valida (a mesma regra vale para o atualizar).
        $erro = $this->validar($nome, $uf);

        // 3. Sem erro de validação: tenta gravar.
        if ($erro === null) {
            try {
                Cidade::inserir($nome, $uf);
                $this->definirMensagem("Cidade $nome/$uf cadastrada com sucesso.");
                $this->redirecionar('index.php?pagina=cidades');
            } catch (mysqli_sql_exception $e) {
                // 1062 = entrada duplicada: a chave única (nome, uf) recusou (RN13).
                // Qualquer outro erro do banco segue para a página de erro.
                if ($e->getCode() !== 1062) {
                    throw $e;
                }
                $erro = "A cidade $nome/$uf já está cadastrada.";
            }
        }

        // 4. Teve erro: mostra o formulário de novo, com o que o usuário digitou.
        $this->renderizar('cidades/formulario', [
            'titulo' => 'Nova cidade',
            'cidade' => ['nome' => $nome, 'uf' => $uf],
            'erro'   => $erro,
        ]);
    }

    /**
     * Mostra o formulário preenchido com os dados de uma cidade existente.
     * URL: index.php?pagina=cidades&acao=editar&id=3
     *
     * Como a cidade tem 'id', o formulário envia para a ação "atualizar".
     */
    public function editar(): void
    {
        // (int): o id vem da URL como texto; vira número ("abc" ou ausente vira 0).
        $id = (int) ($_GET['id'] ?? 0);

        $cidade = Cidade::buscar($id);

        // Id que não existe (link antigo, cidade excluída, URL digitada à mão).
        if ($cidade === null) {
            $this->definirMensagem('Cidade não encontrada.', 'erro');
            $this->redirecionar('index.php?pagina=cidades');
        }

        $this->renderizar('cidades/formulario', [
            'titulo' => 'Editar cidade',
            'cidade' => $cidade,
            'erro'   => null,
        ]);
    }

    /**
     * Recebe o formulário de edição e grava as alterações da cidade.
     * URL: index.php?pagina=cidades&acao=atualizar&id=3 (POST)
     *
     * Deu certo: volta para a listagem com o aviso.
     * Deu erro: mostra o formulário de novo, com a mensagem e o que foi digitado.
     */
    public function atualizar(): void
    {
        // O id vem na URL do formulário (action="...&acao=atualizar&id=3").
        $id = (int) ($_GET['id'] ?? 0);

        // Só aceita o envio do formulário (POST). Quem abrir pela URL vai para a edição.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirecionar("index.php?pagina=cidades&acao=editar&id=$id");
        }

        // A cidade precisa existir: o UPDATE de um id inexistente não dá erro,
        // só não muda nada, e o usuário veria um "atualizada" falso.
        if (Cidade::buscar($id) === null) {
            $this->definirMensagem('Cidade não encontrada.', 'erro');
            $this->redirecionar('index.php?pagina=cidades');
        }

        // 1. Lê os campos e tira os espaços das pontas (igual ao salvar).
        $nome = is_string($_POST['nome'] ?? null) ? trim($_POST['nome']) : '';
        $uf   = is_string($_POST['uf'] ?? null) ? trim($_POST['uf']) : '';

        // 2. Valida com as mesmas regras do cadastro.
        $erro = $this->validar($nome, $uf);

        // 3. Sem erro de validação: tenta gravar.
        if ($erro === null) {
            try {
                Cidade::atualizar($id, $nome, $uf);
                $this->definirMensagem("Cidade $nome/$uf atualizada com sucesso.");
                $this->redirecionar('index.php?pagina=cidades');
            } catch (mysqli_sql_exception $e) {
                // 1062: o novo nome + UF já pertence a OUTRA cidade (RN13).
                if ($e->getCode() !== 1062) {
                    throw $e;
                }
                $erro = "Já existe outra cidade $nome/$uf cadastrada.";
            }
        }

        // 4. Teve erro: formulário de novo. O 'id' faz o formulário continuar
        // enviando para "atualizar" (sem ele, viraria um cadastro novo).
        $this->renderizar('cidades/formulario', [
            'titulo' => 'Editar cidade',
            'cidade' => ['id' => $id, 'nome' => $nome, 'uf' => $uf],
            'erro'   => $erro,
        ]);
    }

    /**
     * Exclui uma cidade e volta para a listagem com o aviso do resultado.
     * URL: index.php?pagina=cidades&acao=excluir&id=3 (POST)
     *
     * Cidade em uso por pessoas ou obras não pode ser excluída (ON DELETE RESTRICT).
     */
    public function excluir(): void
    {
        $id = (int) ($_GET['id'] ?? 0);

        // Excluir altera dados: só por POST (um botão de formulário), nunca por um link.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirecionar('index.php?pagina=cidades');
        }

        // Busca antes para avisar se não existir e para usar o nome no aviso.
        $cidade = Cidade::buscar($id);

        if ($cidade === null) {
            $this->definirMensagem('Cidade não encontrada.', 'erro');
            $this->redirecionar('index.php?pagina=cidades');
        }

        $descricao = $cidade['nome'] . '/' . $cidade['uf'];

        try {
            Cidade::excluir($id);
            $this->definirMensagem("Cidade $descricao excluída com sucesso.");
        } catch (mysqli_sql_exception $e) {
            // 1451 = a chave estrangeira recusou: há pessoas ou obras nesta cidade.
            // Qualquer outro erro do banco segue para a página de erro.
            if ($e->getCode() !== 1451) {
                throw $e;
            }
            $this->definirMensagem(
                "A cidade $descricao não pode ser excluída porque há pessoas ou obras cadastradas nela.",
                'erro'
            );
        }

        // Nos dois casos (excluiu ou não), volta para a listagem, que mostra o aviso.
        $this->redirecionar('index.php?pagina=cidades');
    }

    /**
     * Confere os dados do formulário de cidade (usado no salvar e no atualizar).
     *
     * O formulário já limita os campos no navegador, mas isso pode ser burlado;
     * esta é a validação que vale.
     *
     * @param string $nome nome já sem os espaços das pontas
     * @param string $uf   sigla do estado
     * @return string|null a mensagem do primeiro problema encontrado, ou null se estiver tudo certo
     */
    private function validar(string $nome, string $uf): ?string
    {
        if ($nome === '') {
            return 'Informe o nome da cidade.';
        }

        // mb_strlen conta letras.
        if (mb_strlen($nome) > 60) {
            return 'O nome da cidade pode ter no máximo 60 caracteres.';
        }

        if (!in_array($uf, Cidade::UFS, true)) {
            return 'Selecione uma UF válida.';
        }

        return null;
    }
}
