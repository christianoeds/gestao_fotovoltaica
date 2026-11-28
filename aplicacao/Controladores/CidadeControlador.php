<?php

/**
 * Controlador das cidades (CRUD da tabela "cidade").
 *
 * URL: index.php?pagina=cidades&acao=...
 *   index  → lista as cidades
 *   criar  → mostra o formulário para cadastrar uma cidade nova
 *   salvar → recebe o formulário (POST) e grava a cidade nova
 */
class CidadeControlador extends Controlador
{
    /**
     * Lista todas as cidades.
     */
    public function index(): void
    {
        // 1. Pede os dados ao modelo.
        $cidades = Cidade::listar();

        // 2. Entrega os dados para a visão mostrar.
        $this->renderizar('cidades/index', [
            'titulo'  => 'Cidades',
            'cidades' => $cidades,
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

        // 2. Valida. O formulário já limita os campos, mas isso pode ser burlado.
        $erro = null;

        if ($nome === '') {
            $erro = 'Informe o nome da cidade.';
        } elseif (mb_strlen($nome) > 60) {
            $erro = 'O nome da cidade pode ter no máximo 60 caracteres.';
        } elseif (!in_array($uf, Cidade::UFS, true)) {
            $erro = 'Selecione uma UF válida.';
        }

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
}
