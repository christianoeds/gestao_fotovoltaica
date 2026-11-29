<?php

/**
 * Controlador das concessionárias (CRUD da tabela "concessionaria").
 *
 * URL: index.php?pagina=concessionarias&acao=...
 *   index     → lista as concessionárias
 *   criar     → mostra o formulário para cadastrar uma concessionária nova
 *   salvar    → recebe o formulário (POST) e grava a concessionária nova
 *   editar    → mostra o formulário preenchido com uma concessionária existente (&id=...)
 *   atualizar → recebe o formulário de edição (POST) e grava as alterações (&id=...)
 *   excluir   → exclui uma concessionária (POST, &id=...)
 */
class ConcessionariaControlador extends Controlador
{
    /**
     * Lista as concessionárias, com filtro opcional pelo nome ou pela sigla.
     * URL: index.php?pagina=concessionarias&busca=cemig
     */
    public function index(): void
    {
        // 1. Lê o texto da busca, que vem na URL (formulário GET).
        // is_string: ignora o que não for texto (ex.: busca[]=x).
        $busca = is_string($_GET['busca'] ?? null) ? trim($_GET['busca']) : '';

        // 2. Pede os dados ao modelo (busca vazia traz todas).
        $concessionarias = Concessionaria::listar($busca);

        // 3. Entrega os dados para a visão mostrar.
        // A busca volta para a visão para o campo continuar preenchido.
        $this->renderizar('concessionarias/index', [
            'titulo'          => 'Concessionárias',
            'concessionarias' => $concessionarias,
            'busca'           => $busca,
        ]);
    }

    /**
     * Mostra o formulário vazio para cadastrar uma concessionária nova.
     * O formulário envia os dados para a ação "salvar".
     */
    public function criar(): void
    {
        $this->renderizar('concessionarias/formulario', [
            'titulo'         => 'Nova concessionária',
            'concessionaria' => [],
            'erro'           => null,
        ]);
    }

    /**
     * Recebe o formulário de concessionária nova e grava no banco.
     *
     * Deu certo: volta para a listagem.
     * Deu erro: mostra o formulário de novo, com a mensagem e o que foi digitado.
     */
    public function salvar(): void
    {
        // Só aceita o envio do formulário (POST). Quem abrir pela URL vai para o formulário.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirecionar('index.php?pagina=concessionarias&acao=criar');
        }

        // 1. Lê os campos e tira os espaços das pontas.
        // is_string: ignora o que não for texto (ex.: alguém enviando nome[]=x).
        $nome  = is_string($_POST['nome'] ?? null) ? trim($_POST['nome']) : '';
        $sigla = is_string($_POST['sigla'] ?? null) ? trim($_POST['sigla']) : '';
        $uf    = is_string($_POST['uf'] ?? null) ? trim($_POST['uf']) : '';

        // A sigla é sempre gravada em maiúsculas (cemig-d vira CEMIG-D),
        // como as que já estão no banco. mb_: funciona com letras acentuadas.
        $sigla = mb_strtoupper($sigla);

        // 2. Valida (a mesma regra vale para o atualizar).
        $erro = $this->validar($nome, $sigla, $uf);

        // 3. Sem erro de validação: tenta gravar.
        if ($erro === null) {
            try {
                Concessionaria::inserir($nome, $sigla, $uf);
                $this->definirMensagem("Concessionária $sigla cadastrada com sucesso.");
                $this->redirecionar('index.php?pagina=concessionarias');
            } catch (mysqli_sql_exception $e) {
                // 1062 = entrada duplicada: a chave única uk_concessionaria_sigla recusou.
                // Qualquer outro erro do banco segue para a página de erro.
                if ($e->getCode() !== 1062) {
                    throw $e;
                }
                $erro = "Já existe uma concessionária com a sigla $sigla.";
            }
        }

        // 4. Teve erro: mostra o formulário de novo, com o que o usuário digitou.
        $this->renderizar('concessionarias/formulario', [
            'titulo'         => 'Nova concessionária',
            'concessionaria' => ['nome' => $nome, 'sigla' => $sigla, 'uf' => $uf],
            'erro'           => $erro,
        ]);
    }

    /**
     * Mostra o formulário preenchido com os dados de uma concessionária existente.
     * URL: index.php?pagina=concessionarias&acao=editar&id=3
     *
     * Como a concessionária tem 'id', o formulário envia para a ação "atualizar".
     */
    public function editar(): void
    {
        // (int): o id vem da URL como texto; vira número ("abc" ou ausente vira 0).
        $id = (int) ($_GET['id'] ?? 0);

        $concessionaria = Concessionaria::buscar($id);

        // Id que não existe (link antigo, concessionária excluída, URL digitada à mão).
        if ($concessionaria === null) {
            $this->definirMensagem('Concessionária não encontrada.', 'erro');
            $this->redirecionar('index.php?pagina=concessionarias');
        }

        $this->renderizar('concessionarias/formulario', [
            'titulo'         => 'Editar concessionária',
            'concessionaria' => $concessionaria,
            'erro'           => null,
        ]);
    }

    /**
     * Recebe o formulário de edição e grava as alterações da concessionária.
     * URL: index.php?pagina=concessionarias&acao=atualizar&id=3 (POST)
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
            $this->redirecionar("index.php?pagina=concessionarias&acao=editar&id=$id");
        }

        // A concessionária precisa existir: o UPDATE de um id inexistente não dá erro,
        // só não muda nada, e o usuário veria um "atualizada" falso.
        if (Concessionaria::buscar($id) === null) {
            $this->definirMensagem('Concessionária não encontrada.', 'erro');
            $this->redirecionar('index.php?pagina=concessionarias');
        }

        // 1. Lê os campos e tira os espaços das pontas (igual ao salvar).
        $nome  = is_string($_POST['nome'] ?? null) ? trim($_POST['nome']) : '';
        $sigla = is_string($_POST['sigla'] ?? null) ? trim($_POST['sigla']) : '';
        $uf    = is_string($_POST['uf'] ?? null) ? trim($_POST['uf']) : '';
        $sigla = mb_strtoupper($sigla);

        // 2. Valida com as mesmas regras do cadastro.
        $erro = $this->validar($nome, $sigla, $uf);

        // 3. Sem erro de validação: tenta gravar.
        if ($erro === null) {
            try {
                Concessionaria::atualizar($id, $nome, $sigla, $uf);
                $this->definirMensagem("Concessionária $sigla atualizada com sucesso.");
                $this->redirecionar('index.php?pagina=concessionarias');
            } catch (mysqli_sql_exception $e) {
                // 1062: a nova sigla já pertence a OUTRA concessionária.
                if ($e->getCode() !== 1062) {
                    throw $e;
                }
                $erro = "Já existe outra concessionária com a sigla $sigla.";
            }
        }

        // 4. Teve erro: formulário de novo. O 'id' faz o formulário continuar
        // enviando para "atualizar" (sem ele, viraria um cadastro novo).
        $this->renderizar('concessionarias/formulario', [
            'titulo'         => 'Editar concessionária',
            'concessionaria' => ['id' => $id, 'nome' => $nome, 'sigla' => $sigla, 'uf' => $uf],
            'erro'           => $erro,
        ]);
    }

    /**
     * Exclui uma concessionária e volta para a listagem com o aviso do resultado.
     * URL: index.php?pagina=concessionarias&acao=excluir&id=3 (POST)
     *
     * Concessionária ligada a alguma obra não pode ser excluída (ON DELETE RESTRICT).
     */
    public function excluir(): void
    {
        $id = (int) ($_GET['id'] ?? 0);

        // Excluir altera dados: só por POST (um botão de formulário), nunca por um link.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirecionar('index.php?pagina=concessionarias');
        }

        // Busca antes para avisar se não existir e para usar a sigla no aviso.
        $concessionaria = Concessionaria::buscar($id);

        if ($concessionaria === null) {
            $this->definirMensagem('Concessionária não encontrada.', 'erro');
            $this->redirecionar('index.php?pagina=concessionarias');
        }

        $sigla = $concessionaria['sigla'];

        try {
            Concessionaria::excluir($id);
            $this->definirMensagem("Concessionária $sigla excluída com sucesso.");
        } catch (mysqli_sql_exception $e) {
            // 1451 = a chave estrangeira fk_obra_concessionaria recusou: há obras ligadas a ela.
            // Qualquer outro erro do banco segue para a página de erro.
            if ($e->getCode() !== 1451) {
                throw $e;
            }
            $this->definirMensagem(
                "A concessionária $sigla não pode ser excluída porque há obras ligadas a ela.",
                'erro'
            );
        }

        // Nos dois casos (excluiu ou não), volta para a listagem, que mostra o aviso.
        $this->redirecionar('index.php?pagina=concessionarias');
    }

    /**
     * Confere os dados do formulário de concessionária (usado no salvar e no atualizar).
     *
     * O formulário já limita os campos no navegador, mas isso pode ser burlado;
     * esta é a validação que vale.
     *
     * @param string $nome  nome já sem os espaços das pontas
     * @param string $sigla sigla já em maiúsculas
     * @param string $uf    sigla do estado
     * @return string|null a mensagem do primeiro problema encontrado, ou null se estiver tudo certo
     */
    private function validar(string $nome, string $sigla, string $uf): ?string
    {
        if ($nome === '') {
            return 'Informe o nome da concessionária.';
        }

        // mb_strlen conta letras. Os limites são os tamanhos das colunas.
        if (mb_strlen($nome) > 100) {
            return 'O nome da concessionária pode ter no máximo 100 caracteres.';
        }

        if ($sigla === '') {
            return 'Informe a sigla da concessionária.';
        }

        if (mb_strlen($sigla) > 20) {
            return 'A sigla pode ter no máximo 20 caracteres.';
        }

        // A mesma lista de UFs do formulário de cidades.
        if (!in_array($uf, Cidade::UFS, true)) {
            return 'Selecione uma UF válida.';
        }

        return null;
    }
}
