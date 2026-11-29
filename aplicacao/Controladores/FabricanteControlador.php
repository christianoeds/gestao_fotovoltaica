<?php

/**
 * Controlador dos fabricantes (CRUD da tabela "fabricante").
 *
 * URL: index.php?pagina=fabricantes&acao=...
 *   index     → lista os fabricantes
 *   criar     → mostra o formulário para cadastrar um fabricante novo
 *   salvar    → recebe o formulário (POST) e grava o fabricante novo
 *   editar    → mostra o formulário preenchido com um fabricante existente (&id=...)
 *   atualizar → recebe o formulário de edição (POST) e grava as alterações (&id=...)
 *   excluir   → exclui um fabricante (POST, &id=...)
 */
class FabricanteControlador extends Controlador
{
    /**
     * Lista os fabricantes, com filtro opcional pelo nome.
     * URL: index.php?pagina=fabricantes&busca=solar
     */
    public function index(): void
    {
        // 1. Lê o texto da busca, que vem na URL (formulário GET).
        // is_string: ignora o que não for texto (ex.: busca[]=x).
        $busca = is_string($_GET['busca'] ?? null) ? trim($_GET['busca']) : '';

        // 2. Pede os dados ao modelo (busca vazia traz todos).
        $fabricantes = Fabricante::listar($busca);

        // 3. Entrega os dados para a visão mostrar.
        // A busca volta para a visão para o campo continuar preenchido.
        $this->renderizar('fabricantes/index', [
            'titulo'      => 'Fabricantes',
            'fabricantes' => $fabricantes,
            'busca'       => $busca,
        ]);
    }

    /**
     * Mostra o formulário vazio para cadastrar um fabricante novo.
     * O formulário envia os dados para a ação "salvar".
     */
    public function criar(): void
    {
        $this->renderizar('fabricantes/formulario', [
            'titulo'     => 'Novo fabricante',
            'fabricante' => [],
            'erro'       => null,
        ]);
    }

    /**
     * Recebe o formulário de fabricante novo e grava no banco.
     *
     * Deu certo: volta para a listagem.
     * Deu erro: mostra o formulário de novo, com a mensagem e o que foi digitado.
     */
    public function salvar(): void
    {
        // Só aceita o envio do formulário (POST). Quem abrir pela URL vai para o formulário.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirecionar('index.php?pagina=fabricantes&acao=criar');
        }

        // 1. Lê os campos e tira os espaços das pontas.
        // is_string: ignora o que não for texto (ex.: alguém enviando nome[]=x).
        $nome       = is_string($_POST['nome'] ?? null) ? trim($_POST['nome']) : '';
        $paisOrigem = is_string($_POST['paisOrigem'] ?? null) ? trim($_POST['paisOrigem']) : '';

        // 2. Valida (a mesma regra vale para o atualizar).
        $erro = $this->validar($nome, $paisOrigem);

        // 3. Sem erro de validação: tenta gravar.
        if ($erro === null) {
            try {
                Fabricante::inserir($nome, $paisOrigem);
                $this->definirMensagem("Fabricante $nome/$paisOrigem cadastrado com sucesso.");
                $this->redirecionar('index.php?pagina=fabricantes');
            } catch (mysqli_sql_exception $e) {
                // 1062 = entrada duplicada: a chave única uk_fabricante_nome recusou.
                // Qualquer outro erro do banco segue para a página de erro.
                if ($e->getCode() !== 1062) {
                    throw $e;
                }
                $erro = "O fabricante $nome já está cadastrado.";
            }
        }

        // 4. Teve erro: mostra o formulário de novo, com o que o usuário digitou.
        $this->renderizar('fabricantes/formulario', [
            'titulo'     => 'Novo fabricante',
            'fabricante' => ['nome' => $nome, 'paisOrigem' => $paisOrigem],
            'erro'       => $erro,
        ]);
    }

    /**
     * Mostra o formulário preenchido com os dados de um fabricante existente.
     * URL: index.php?pagina=fabricantes&acao=editar&id=3
     *
     * Como o fabricante tem 'id', o formulário envia para a ação "atualizar".
     */
    public function editar(): void
    {
        // (int): o id vem da URL como texto; vira número ("abc" ou ausente vira 0).
        $id = (int) ($_GET['id'] ?? 0);

        $fabricante = Fabricante::buscar($id);

        // Id que não existe (link antigo, fabricante excluído, URL digitada à mão).
        if ($fabricante === null) {
            $this->definirMensagem('Fabricante não encontrado.', 'erro');
            $this->redirecionar('index.php?pagina=fabricantes');
        }

        $this->renderizar('fabricantes/formulario', [
            'titulo'     => 'Editar fabricante',
            'fabricante' => $fabricante,
            'erro'       => null,
        ]);
    }

    /**
     * Recebe o formulário de edição e grava as alterações do fabricante.
     * URL: index.php?pagina=fabricantes&acao=atualizar&id=3 (POST)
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
            $this->redirecionar("index.php?pagina=fabricantes&acao=editar&id=$id");
        }

        // O fabricante precisa existir: o UPDATE de um id inexistente não dá erro,
        // só não muda nada, e o usuário veria um "atualizado" falso.
        if (Fabricante::buscar($id) === null) {
            $this->definirMensagem('Fabricante não encontrado.', 'erro');
            $this->redirecionar('index.php?pagina=fabricantes');
        }

        // 1. Lê os campos e tira os espaços das pontas (igual ao salvar).
        $nome       = is_string($_POST['nome'] ?? null) ? trim($_POST['nome']) : '';
        $paisOrigem = is_string($_POST['paisOrigem'] ?? null) ? trim($_POST['paisOrigem']) : '';

        // 2. Valida com as mesmas regras do cadastro.
        $erro = $this->validar($nome, $paisOrigem);

        // 3. Sem erro de validação: tenta gravar.
        if ($erro === null) {
            try {
                Fabricante::atualizar($id, $nome, $paisOrigem);
                $this->definirMensagem("Fabricante $nome/$paisOrigem atualizado com sucesso.");
                $this->redirecionar('index.php?pagina=fabricantes');
            } catch (mysqli_sql_exception $e) {
                // 1062: o novo nome já pertence a OUTRO fabricante.
                if ($e->getCode() !== 1062) {
                    throw $e;
                }
                $erro = "Já existe outro fabricante chamado $nome.";
            }
        }

        // 4. Teve erro: formulário de novo. O 'id' faz o formulário continuar
        // enviando para "atualizar" (sem ele, viraria um cadastro novo).
        $this->renderizar('fabricantes/formulario', [
            'titulo'     => 'Editar fabricante',
            'fabricante' => ['id' => $id, 'nome' => $nome, 'paisOrigem' => $paisOrigem],
            'erro'       => $erro,
        ]);
    }

    /**
     * Exclui um fabricante e volta para a listagem com o aviso do resultado.
     * URL: index.php?pagina=fabricantes&acao=excluir&id=3 (POST)
     *
     * Fabricante em uso por algum equipamento não pode ser excluído (ON DELETE RESTRICT).
     */
    public function excluir(): void
    {
        $id = (int) ($_GET['id'] ?? 0);

        // Excluir altera dados: só por POST (um botão de formulário), nunca por um link.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirecionar('index.php?pagina=fabricantes');
        }

        // Busca antes para avisar se não existir e para usar o nome no aviso.
        $fabricante = Fabricante::buscar($id);

        if ($fabricante === null) {
            $this->definirMensagem('Fabricante não encontrado.', 'erro');
            $this->redirecionar('index.php?pagina=fabricantes');
        }

        $descricao = $fabricante['nome'] . '/' . $fabricante['paisOrigem'];

        try {
            Fabricante::excluir($id);
            $this->definirMensagem("Fabricante $descricao excluído com sucesso.");
        } catch (mysqli_sql_exception $e) {
            // 1451 = a chave estrangeira recusou: este fabricante está sendo usado.
            // Qualquer outro erro do banco segue para a página de erro.
            if ($e->getCode() !== 1451) {
                throw $e;
            }
            $this->definirMensagem(
                "O fabricante $descricao não pode ser excluído porque está sendo usado por algum equipamento.",
                'erro'
            );
        }

        // Nos dois casos (excluiu ou não), volta para a listagem, que mostra o aviso.
        $this->redirecionar('index.php?pagina=fabricantes');
    }

    /**
     * Confere os dados do formulário de fabricante (usado no salvar e no atualizar).
     *
     * O formulário já limita os campos no navegador, mas isso pode ser burlado;
     * esta é a validação que vale.
     *
     * @param string $nome        nome já sem os espaços das pontas
     * @param string $paisOrigem  país de origem
     * @return string|null a mensagem do primeiro problema encontrado, ou null se estiver tudo certo
     */
    private function validar(string $nome, string $paisOrigem): ?string
    {
        if ($nome === '') {
            return 'Informe o nome do fabricante.';
        }

        if ($paisOrigem === '') {
            return 'Informe o país de origem do fabricante.';
        }

        // mb_strlen conta letras.
        if (mb_strlen($nome) > 60) {
            return 'O nome do fabricante pode ter no máximo 60 caracteres.';
        }

        if (mb_strlen($paisOrigem) > 60) {
            return 'O nome do país de origem pode ter no máximo 60 caracteres.';
        }

        return null;
    }
}
