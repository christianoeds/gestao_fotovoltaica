<?php

/**
 * Controlador dos relatórios (UC11, "Emitir relatórios").
 *
 * URL: index.php?pagina=relatorios&acao=...
 *   index → lista os relatórios disponíveis, cada um com uma frase explicando o que mostra (passo 2)
 *   ver   → executa um relatório e mostra o resultado em tabela (passos 3 e 4)
 *           (&relatorio=obras-atrasadas; nos relatórios com parâmetro, também &valor=6)
 *
 * Os 12 relatórios ficam descritos na constante RELATORIOS: o título, a frase, a
 * função do modelo Relatorio que faz a consulta, o parâmetro (se houver) e as
 * colunas que a tabela mostra. Assim, as duas ações e as visões servem para todos
 * os relatórios: para acrescentar um, basta uma função no modelo e uma entrada aqui.
 *
 * Só consulta: nenhuma ação grava dados. Por isso o parâmetro vem por GET (na URL),
 * como a busca das listas, e não por POST.
 */
class RelatorioControlador extends Controlador
{
    /**
     * Os relatórios, pela chave que vai na URL (&relatorio=...).
     *
     * Cada um tem:
     *   'rf'        o requisito funcional (RF11 a RF22);
     *   'tipo'      o tipo de consulta (junção, agrupamento, datas, aninhada);
     *   'titulo'    o título da página;
     *   'descricao' a frase que explica o que o relatório mostra (UC11, passo 2);
     *   'funcao'    o nome da função do modelo Relatorio que faz a consulta;
     *   'parametro' null, ou o valor que o usuário informa (UC11, A1):
     *                 'rotulo' texto do campo, 'sufixo' unidade depois do campo,
     *                 'padrao' valor sugerido no campo, 'maximo' maior valor aceito;
     *   'colunas'   as colunas da tabela, na ordem em que aparecem:
     *                 chave do resultado => [título da coluna, formato].
     *
     * Formatos (quem aplica é a visão):
     *   'texto'     o valor como está;
     *   'obra'      número da obra (vira link para os detalhes);
     *   'inteiro'   número inteiro;
     *   'dinheiro'  valor em reais (Formato::valor);
     *   'data'      data DD/MM/AAAA (Formato::data);
     *   'dias'      quantidade de dias (com uma casa decimal, se for média);
     *   'kwp'       potência em kWp;
     *   'documento' CPF ou CNPJ pontuado (Formato::cpfCnpj);
     *   'tipoEquipamento' o texto de Equipamento::TIPOS ('modulo' → 'Módulo');
     *   'mes'       o nome do mês (3 → 'Março').
     */
    private const RELATORIOS = [
        'obras' => [
            'rf'        => 'RF11',
            'tipo'      => 'Junção',
            'titulo'    => 'Obras com cliente, engenheiro e local',
            'descricao' => 'Todas as obras com o cliente, o engenheiro responsável, a concessionária e a cidade da instalação.',
            'funcao'    => 'listarObras',
            'parametro' => null,
            'colunas'   => [
                'id'             => ['Obra', 'obra'],
                'cliente'        => ['Cliente', 'texto'],
                'engenheiro'     => ['Engenheiro', 'texto'],
                'concessionaria' => ['Concessionária', 'texto'],
                'cidade'         => ['Cidade', 'texto'],
                'estado'         => ['UF', 'texto'],
                'dataContrato'   => ['Contrato', 'data'],
                'valorContrato'  => ['Valor', 'dinheiro'],
            ],
        ],
        'equipamentos-por-obra' => [
            'rf'        => 'RF12',
            'tipo'      => 'Junção',
            'titulo'    => 'Equipamentos instalados em cada obra',
            'descricao' => 'Os equipamentos de cada obra, com o fabricante, a quantidade e o valor cobrado.',
            'funcao'    => 'listarEquipamentosInstalados',
            'parametro' => null,
            'colunas'   => [
                'obra_id'       => ['Obra', 'obra'],
                'tipo'          => ['Tipo', 'tipoEquipamento'],
                'modelo'        => ['Modelo', 'texto'],
                'fabricante'    => ['Fabricante', 'texto'],
                'quantidade'    => ['Qtd.', 'inteiro'],
                'valorUnitario' => ['Valor unitário', 'dinheiro'],
                'total'         => ['Total', 'dinheiro'],
            ],
        ],
        'clientes' => [
            'rf'        => 'RF13',
            'tipo'      => 'Junção',
            'titulo'    => 'Clientes por tipo e cidade',
            'descricao' => 'Os clientes com o CPF ou CNPJ, o tipo (pessoa física ou jurídica) e a cidade onde moram.',
            'funcao'    => 'listarClientes',
            'parametro' => null,
            'colunas'   => [
                'cliente'   => ['Cliente', 'texto'],
                'documento' => ['CPF/CNPJ', 'documento'],
                'tipo'      => ['Tipo', 'texto'],
                'cidade'    => ['Cidade', 'texto'],
                'estado'    => ['UF', 'texto'],
            ],
        ],
        'potencia-por-engenheiro' => [
            'rf'        => 'RF14',
            'tipo'      => 'Agrupamento',
            'titulo'    => 'Potência instalada por engenheiro',
            'descricao' => 'A soma da potência dos módulos (kWp) das obras concluídas de cada engenheiro.',
            'funcao'    => 'potInstaladaPorEngenheiro',
            'parametro' => null,
            'colunas'   => [
                'engenheiro'        => ['Engenheiro', 'texto'],
                'potenciaInstalada' => ['Potência instalada', 'kwp'],
            ],
        ],
        'vendas-por-mes' => [
            'rf'        => 'RF15',
            'tipo'      => 'Agrupamento',
            'titulo'    => 'Vendas por mês',
            'descricao' => 'Quantas obras foram contratadas e o valor total vendido em cada mês.',
            'funcao'    => 'obrasPorMes',
            'parametro' => null,
            'colunas'   => [
                'ano'        => ['Ano', 'texto'],
                'mes'        => ['Mês', 'mes'],
                'quantidade' => ['Obras', 'inteiro'],
                'valorTotal' => ['Valor vendido', 'dinheiro'],
            ],
        ],
        'concessionarias-por-obras' => [
            'rf'        => 'RF16',
            'tipo'      => 'Agrupamento',
            'titulo'    => 'Concessionárias com mais obras',
            'descricao' => 'As concessionárias que têm mais obras do que a quantidade informada.',
            'funcao'    => 'listarConcessionariasPorQtdeObras',
            'parametro' => [
                'rotulo' => 'Mais de',
                'sufixo' => 'obras',
                'padrao' => 2,
                'maximo' => 100000,
            ],
            'colunas'   => [
                'nome'      => ['Concessionária', 'texto'],
                'sigla'     => ['Sigla', 'texto'],
                'qtdeObras' => ['Obras', 'inteiro'],
            ],
        ],
        'tempo-homologacao' => [
            'rf'        => 'RF17',
            'tipo'      => 'Datas',
            'titulo'    => 'Tempo de homologação das obras',
            'descricao' => 'Quantos dias cada obra levou entre o protocolo e a aprovação na concessionária.',
            'funcao'    => 'tempoHomologacao',
            'parametro' => null,
            'colunas'   => [
                'obra'           => ['Obra', 'obra'],
                'sigla'          => ['Concessionária', 'texto'],
                'dataProtocolo'  => ['Protocolo', 'data'],
                'dataAprovacao'  => ['Aprovação', 'data'],
                'tempoAprovacao' => ['Tempo', 'dias'],
            ],
        ],
        'obras-atrasadas' => [
            'rf'        => 'RF18',
            'tipo'      => 'Datas',
            'titulo'    => 'Obras atrasadas',
            'descricao' => 'As obras não concluídas cuja data prevista já passou, e há quantos dias.',
            'funcao'    => 'obrasAtrasadas',
            'parametro' => null,
            'colunas'   => [
                'obra'         => ['Obra', 'obra'],
                'cliente'      => ['Cliente', 'texto'],
                'dataPrevista' => ['Prevista para', 'data'],
                'tempoAtraso'  => ['Atraso', 'dias'],
            ],
        ],
        'garantias-a-vencer' => [
            'rf'        => 'RF19',
            'tipo'      => 'Datas',
            'titulo'    => 'Garantias a vencer',
            'descricao' => 'Os equipamentos instalados cuja garantia vence nos próximos meses.',
            'funcao'    => 'garantiasAVencer',
            'parametro' => [
                'rotulo' => 'Nos próximos',
                'sufixo' => 'meses',
                'padrao' => 6,
                'maximo' => 1200,
            ],
            'colunas'   => [
                'obra'              => ['Obra', 'obra'],
                'cliente'           => ['Cliente', 'texto'],
                'tipoEquipamento'   => ['Tipo', 'tipoEquipamento'],
                'modeloEquipamento' => ['Modelo', 'texto'],
                'dataConclusao'     => ['Conclusão', 'data'],
                'fimGarantia'       => ['Fim da garantia', 'data'],
                'diasRestantes'     => ['Faltam', 'dias'],
            ],
        ],
        'obras-acima-da-media' => [
            'rf'        => 'RF20',
            'tipo'      => 'Aninhada',
            'titulo'    => 'Obras acima da média',
            'descricao' => 'As obras com valor de contrato maior que a média de todas as obras.',
            'funcao'    => 'obrasAcimaDaMedia',
            'parametro' => null,
            'colunas'   => [
                'numObra'       => ['Obra', 'obra'],
                'cliente'       => ['Cliente', 'texto'],
                'dataContrato'  => ['Contrato', 'data'],
                'valorContrato' => ['Valor', 'dinheiro'],
            ],
        ],
        'equipamentos-nunca-usados' => [
            'rf'        => 'RF21',
            'tipo'      => 'Aninhada',
            'titulo'    => 'Equipamentos nunca usados',
            'descricao' => 'Os equipamentos do catálogo que ainda não foram usados em nenhuma obra.',
            'funcao'    => 'equipamentosNuncaUsados',
            'parametro' => null,
            'colunas'   => [
                'tipo'       => ['Tipo', 'tipoEquipamento'],
                'modelo'     => ['Modelo', 'texto'],
                'fabricante' => ['Fabricante', 'texto'],
                'precoAtual' => ['Preço atual', 'dinheiro'],
            ],
        ],
        'concessionaria-mais-demorada' => [
            'rf'        => 'RF22',
            'tipo'      => 'Aninhada',
            'titulo'    => 'Concessionária que mais demora para homologar',
            'descricao' => 'A concessionária com a maior média de dias entre o protocolo e a aprovação.',
            'funcao'    => 'concessionariaMaisDemorada',
            'parametro' => null,
            'colunas'   => [
                'nome'          => ['Concessionária', 'texto'],
                'sigla'         => ['Sigla', 'texto'],
                'diasAprovacao' => ['Média', 'dias'],
            ],
        ],
    ];

    /**
     * Mostra a lista dos relatórios disponíveis (UC11, passo 2).
     * URL: index.php?pagina=relatorios
     */
    public function index(): void
    {
        $this->renderizar('relatorios/index', [
            'titulo'     => 'Relatórios',
            'relatorios' => self::RELATORIOS,
        ]);
    }

    /**
     * Executa um relatório e mostra o resultado (UC11, passos 3 e 4).
     * URL: index.php?pagina=relatorios&acao=ver&relatorio=obras-atrasadas
     *
     * Relatório com parâmetro (UC11, A1):
     *   - sem &valor=: mostra só o campo, preenchido com o valor sugerido, e o botão Gerar;
     *   - com &valor=: confere o valor (E2) e, se estiver certo, executa a consulta.
     * URL: index.php?pagina=relatorios&acao=ver&relatorio=garantias-a-vencer&valor=6
     */
    public function ver(): void
    {
        // is_string: ignora o que não for texto (ex.: relatorio[]=x).
        $chave = is_string($_GET['relatorio'] ?? null) ? $_GET['relatorio'] : '';

        // Chave que não está na lista (link antigo, URL digitada à mão): volta para a lista.
        if (!array_key_exists($chave, self::RELATORIOS)) {
            $this->definirMensagem('Relatório não encontrado.', 'erro');
            $this->redirecionar('index.php?pagina=relatorios');
        }

        $relatorio = self::RELATORIOS[$chave];
        $parametro = $relatorio['parametro'];

        // A função do modelo, como "callable": [classe, nome da função].
        // $consulta() chama, por exemplo, Relatorio::obrasAtrasadas().
        $consulta = [Relatorio::class, $relatorio['funcao']];

        // null = a consulta não foi executada (só o campo do parâmetro aparece).
        // [] = executada, sem resultado (a visão mostra "Nenhum registro encontrado", E1).
        $linhas = null;
        $valor  = '';
        $erro   = null;

        if ($parametro === null) {
            // Relatório sem parâmetro: executa direto.
            $linhas = $consulta();
        } elseif (!isset($_GET['valor'])) {
            // Com parâmetro, primeira vez na página: o campo vem com o valor sugerido.
            $valor = (string) $parametro['padrao'];
        } else {
            // Com parâmetro, depois do Gerar: confere o valor antes de executar.
            $valor = is_string($_GET['valor']) ? trim($_GET['valor']) : '';
            $erro  = $this->validarParametro($valor, $parametro);

            if ($erro === null) {
                // (int): o valor já foi conferido; a função do modelo espera um inteiro.
                $linhas = $consulta((int) $valor);
            }
        }

        $this->renderizar('relatorios/ver', [
            'titulo'    => $relatorio['titulo'],
            'chave'     => $chave,
            'relatorio' => $relatorio,
            'linhas'    => $linhas,
            'valor'     => $valor,
            'erro'      => $erro,
        ]);
    }

    /**
     * Confere o valor informado pelo usuário (UC11, E2): precisa ser um número
     * inteiro positivo, e não maior que o máximo do relatório.
     *
     * @param string $valor     o valor como veio da URL
     * @param array  $parametro a descrição do parâmetro do relatório (com 'sufixo' e 'maximo')
     * @return string|null a mensagem do problema, ou null se o valor estiver certo
     */
    private function validarParametro(string $valor, array $parametro): ?string
    {
        if ($valor === '') {
            return "Informe a quantidade de {$parametro['sufixo']}.";
        }

        // FILTER_VALIDATE_INT com min_range 1: aceita só inteiros a partir de 1.
        // "2,5", "abc", "0" e "-3" devolvem false.
        $numero = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($numero === false) {
            return 'Informe um número inteiro maior que zero.';
        }

        // O máximo evita valores absurdos (ex.: 99999999 meses).
        if ($numero > $parametro['maximo']) {
            return 'O valor pode ser no máximo ' . number_format($parametro['maximo'], 0, ',', '.') . '.';
        }

        return null;
    }
}
