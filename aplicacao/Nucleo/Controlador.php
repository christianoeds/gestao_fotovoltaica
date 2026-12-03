<?php

/**
 * Classe base dos controladores.
 *
 * Todo controlador do sistema herda desta classe para usar os métodos comuns:
 *   renderizar()      monta a tela dentro do layout
 *   redirecionar()    manda o navegador para outra página
 *   definirMensagem() guarda um aviso para a próxima página (ex.: "Cidade cadastrada")
 *   retirarMensagem() pega o aviso guardado e o apaga da sessão
 *   lerTextos()       lê campos do formulário (POST) como texto
 *
 * Uso dentro de um controlador:
 *   $this->renderizar('cidades/index', [
 *       'titulo'  => 'Cidades',
 *       'cidades' => $listaDeCidades,
 *   ]);
 */
abstract class Controlador
{
    /**
     * Mostra uma visão (tela) dentro do layout comum.
     *
     * @param string $visao caminho da visão dentro de aplicacao/Visoes, sem ".php"
     *                      (ex.: 'cidades/index' → aplicacao/Visoes/cidades/index.php)
     * @param array  $dados variáveis para a visão e o layout: cada chave vira uma
     *                      variável (ex.: 'titulo' => 'Cidades' vira $titulo)
     */
    protected function renderizar(string $visao, array $dados = []): void
    {
        $arquivoVisao = RAIZ . "/aplicacao/Visoes/$visao.php";

        if (!is_file($arquivoVisao)) {
            throw new RuntimeException("Visão não encontrada: $visao");
        }

        // Aviso guardado antes de um redirecionamento (ou null, se não houver).
        // Sai da sessão aqui, então aparece uma vez só. Quem mostra é o layout.
        $mensagem = $this->retirarMensagem();

        // Transforma cada chave do array em uma variável.
        // EXTR_SKIP: não sobrescreve variáveis que já existem aqui ($visao, $arquivoVisao...).
        extract($dados, EXTR_SKIP);

        // Executa a visão guardando o HTML numa variável, em vez de mandar direto
        // para o navegador. Esse HTML vira o $conteudo que o layout exibe.
        ob_start();
        try {
            require $arquivoVisao;
        } catch (Throwable $erro) {
            // Se a visão der erro, descarta o HTML pela metade e repassa o erro.
            ob_end_clean();
            throw $erro;
        }
        $conteudo = ob_get_clean();

        require RAIZ . '/aplicacao/Visoes/comum/layout.php';
    }

    /**
     * Manda o navegador abrir outra página e encerra a execução.
     *
     * Usado depois de gravar algo (POST), para o navegador sair da página do
     * formulário e não reenviar os dados se o usuário apertar F5.
     *
     * @param string $destino endereço da página (ex.: 'index.php?pagina=cidades')
     */
    protected function redirecionar(string $destino): void
    {
        header('Location: ' . $destino);
        exit;
    }

    /**
     * Guarda um aviso na sessão para ser mostrado na próxima página.
     *
     * Usado antes de redirecionar: o aviso "sobrevive" ao redirecionamento
     * e aparece na página seguinte.
     *
     * @param string $texto o aviso (ex.: 'Cidade cadastrada com sucesso.')
     * @param string $tipo  'sucesso' (verde) ou 'erro' (vermelho)
     */
    protected function definirMensagem(string $texto, string $tipo = 'sucesso'): void
    {
        $_SESSION['mensagem'] = [
            'texto' => $texto,
            'tipo'  => $tipo,
        ];
    }

    /**
     * Pega o aviso guardado na sessão e o apaga de lá, para que apareça uma vez só.
     *
     * @return array|null ['texto' => ..., 'tipo' => ...], ou null se não houver aviso
     */
    protected function retirarMensagem(): ?array
    {
        $mensagem = $_SESSION['mensagem'] ?? null;
        unset($_SESSION['mensagem']);

        return $mensagem;
    }

    /**
     * Lê campos do formulário (POST), como texto e sem os espaços das pontas.
     *
     * Uso: $campos = $this->lerTextos(['nome', 'crea']);
     *      // ['nome' => 'Ana', 'crea' => '0412345601D-MG']
     *
     * @param array $nomes nomes dos campos
     * @return array um texto para cada nome ('' se o campo não veio)
     */
    protected function lerTextos(array $nomes): array
    {
        $campos = [];

        foreach ($nomes as $nome) {
            // is_string: ignora o que não for texto (ex.: alguém enviando nome[]=x).
            $campos[$nome] = is_string($_POST[$nome] ?? null) ? trim($_POST[$nome]) : '';
        }

        return $campos;
    }
}
