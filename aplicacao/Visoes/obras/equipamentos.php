<?php
/**
 * Visão dos equipamentos da obra (UC09): a lista dos itens e o formulário
 * para adicionar um equipamento ou editar um item.
 *
 * Variáveis recebidas do ObraControlador (pelo renderizarEquipamentos()):
 *   $obra          a obra (Obra::buscar()), com o 'potenciaKwp' já atualizado
 *   $itens         os equipamentos da obra (ObraEquipamento::listarDaObra()); cada um com
 *                  'equipamento_id', 'tipo', 'modelo', 'fabricante', 'potenciaW', 'quantidade',
 *                  'valorUnitario', 'precoAtual', 'valorTotal', 'potenciaTotalW',
 *                  'garantiaAnos' e 'fimGarantia'
 *   $equipamentos  o catálogo inteiro (Equipamento::listar()), para o <select>
 *   $item          o item que está sendo editado, ou null (formulário de adicionar)
 *   $campos        valores dos campos: 'equipamento_id', 'quantidade' e 'valorUnitario'
 *   $erro          mensagem de erro, ou null
 *
 * Esta visão roda no mesmo escopo do layout: nenhuma variável daqui usa os nomes
 * que ele usa ($titulo, $conteudo, $mensagem, $pagina, $paginaAtual, $icone...).
 *
 * Componentes do daisyUI usados: alert, stats, card, fieldset, select, input, badge, table e btn.
 */

/** @var array $obra */
/** @var array $itens */
/** @var array $equipamentos */
/** @var array|null $item */
/** @var array $campos */
/** @var string|null $erro */

$id       = (int) $obra['id'];
$editando = $item !== null;

// Totais da lista. array_column pega uma coluna de todos os itens; array_sum soma.
$valorEquipamentos = array_sum(array_column($itens, 'valorTotal'));
$unidades          = array_sum(array_column($itens, 'quantidade'));

// Ids dos equipamentos que já estão na obra: no <select> eles aparecem desativados
// (UC09, E2: o mesmo equipamento não entra duas vezes; para mudar, edita-se o item).
$idsNaObra = array_map('intval', array_column($itens, 'equipamento_id'));

// Catálogo agrupado por tipo, na ordem de Equipamento::TIPOS (módulo, inversor...),
// para os <optgroup> do <select>.
$catalogoPorTipo = [];

foreach (Equipamento::TIPOS as $valorTipo => $textoTipo) {
    $catalogoPorTipo[$textoTipo] = [];
}

foreach ($equipamentos as $equipamento) {
    $catalogoPorTipo[Equipamento::TIPOS[$equipamento['tipo']]][] = $equipamento;
}

// Valor atual do <select>, como texto (o POST manda texto; o banco, número).
$equipamentoAtual = (string) $campos['equipamento_id'];

// Endereço da própria página (para o Cancelar da edição e os links).
$urlPagina = "index.php?pagina=obras&acao=equipamentos&id=$id";
?>
<div class="max-w-6xl space-y-4">

    <!-- Volta para os detalhes, de onde esta página foi aberta (UC09, passo 1) -->
    <div class="flex flex-wrap items-center justify-between gap-2">
        <a
            href="index.php?pagina=obras&acao=detalhes&id=<?= $id ?>"
            class="btn btn-ghost btn-sm"
        >
            <i data-lucide="arrow-left" class="size-4"></i>
            Obra nº <?= $id ?> · <?= htmlspecialchars($obra['cliente']) ?>
        </a>
    </div>

    <?php if (!empty($erro)): ?>
        <div
            role="alert"
            class="alert alert-soft alert-error"
        >
            <i data-lucide="circle-alert" class="size-4 shrink-0"></i>
            <span><?= htmlspecialchars($erro) ?></span>
        </div>
    <?php endif; ?>

    <!-- ===== Números da obra ===== -->
    <div class="stats stats-vertical md:stats-horizontal w-full bg-base-100 shadow-sm">
        <!-- RN08: muda a cada módulo adicionado, editado ou removido -->
        <div class="stat">
            <div class="stat-figure text-primary">
                <i data-lucide="sun" class="size-7"></i>
            </div>
            <div class="stat-title">Potência da usina</div>
            <div class="stat-value text-2xl tabular-nums"><?= Formato::valor($obra['potenciaKwp']) ?> kWp</div>
            <div class="stat-desc">Soma dos módulos ÷ 1000</div>
        </div>

        <div class="stat">
            <div class="stat-title">Equipamentos</div>
            <div class="stat-value text-2xl tabular-nums"><?= count($itens) ?></div>
            <div class="stat-desc"><?= (int) $unidades ?> unidade(s) ao todo</div>
        </div>

        <div class="stat">
            <div class="stat-title">Valor em equipamentos</div>
            <div class="stat-value text-2xl tabular-nums">R$ <?= Formato::valor($valorEquipamentos) ?></div>
            <div class="stat-desc">Contrato: R$ <?= Formato::valor($obra['valorContrato']) ?></div>
        </div>
    </div>

    <!-- ===== Formulário: adicionar ou editar ===== -->
    <?php if ($editando): ?>

        <!-- Editar um item: o equipamento não muda (faz parte da chave primária);
             só a quantidade e o valor unitário. -->
        <form
            method="post"
            action="index.php?pagina=obras&acao=atualizarEquipamento&id=<?= $id ?>&equipamento=<?= (int) $item['equipamento_id'] ?>"
            class="card border border-primary/40 bg-base-100 shadow-sm"
        >
            <div class="card-body gap-4">
                <h2 class="card-title text-base">
                    <i data-lucide="pencil" class="size-4 text-primary"></i>
                    Editar <?= Equipamento::TIPOS[$item['tipo']] ?> <?= htmlspecialchars($item['modelo']) ?>
                    <span class="font-normal text-base-content/60">(<?= htmlspecialchars($item['fabricante']) ?>)</span>
                </h2>

                <!-- items-end: os campos e os botões alinhados pela base -->
                <div class="grid items-end gap-4 sm:grid-cols-4">
                    <fieldset class="fieldset">
                        <label
                            for="quantidade"
                            class="fieldset-legend"
                        >
                            Quantidade
                        </label>
                        <input
                            type="number"
                            id="quantidade"
                            name="quantidade"
                            required
                            autofocus
                            min="1"
                            step="1"
                            value="<?= htmlspecialchars($campos['quantidade']) ?>"
                            class="input w-full tabular-nums"
                        >
                    </fieldset>

                    <fieldset class="fieldset">
                        <label
                            for="valorUnitario"
                            class="fieldset-legend"
                        >
                            Valor unitário
                        </label>
                        <label class="input w-full">
                            <span class="label">R$</span>
                            <input
                                type="text"
                                id="valorUnitario"
                                name="valorUnitario"
                                required
                                inputmode="decimal"
                                value="<?= htmlspecialchars($campos['valorUnitario']) ?>"
                                class="tabular-nums"
                            >
                        </label>
                    </fieldset>

                    <!-- RN07: o preço do catálogo só como referência; o valor da obra é o gravado -->
                    <p class="pb-3 text-sm text-base-content/60">
                        Catálogo hoje: R$ <?= Formato::valor($item['precoAtual']) ?>
                    </p>

                    <div class="flex gap-2 pb-1">
                        <button
                            type="submit"
                            class="btn btn-primary"
                        >
                            <i data-lucide="save" class="size-4"></i>
                            Salvar
                        </button>
                        <a
                            href="<?= $urlPagina ?>"
                            class="btn btn-ghost"
                        >
                            Cancelar
                        </a>
                    </div>
                </div>
            </div>
        </form>

    <?php else: ?>

        <!-- Adicionar um equipamento (UC09, passos 3 a 6) -->
        <form
            method="post"
            action="index.php?pagina=obras&acao=adicionarEquipamento&id=<?= $id ?>"
            class="card bg-base-100 shadow-sm"
        >
            <div class="card-body gap-4">
                <h2 class="card-title text-base">
                    <i data-lucide="plus" class="size-4 text-base-content/60"></i>
                    Adicionar equipamento
                </h2>

                <!-- 6 colunas: o equipamento ocupa 3; quantidade, valor e o botão, 1 cada -->
                <div class="grid items-end gap-4 sm:grid-cols-6">
                    <fieldset class="fieldset sm:col-span-3">
                        <label
                            for="equipamento_id"
                            class="fieldset-legend"
                        >
                            Equipamento
                        </label>
                        <!-- data-preco: o preço atual do catálogo, guardado na própria opção,
                             para o script abaixo preencher o valor unitário (RN07). -->
                        <select
                            id="equipamento_id"
                            name="equipamento_id"
                            required
                            class="select w-full"
                        >
                            <option value="">Selecione</option>
                            <?php foreach ($catalogoPorTipo as $textoTipo => $equipamentosDoTipo): ?>
                                <?php if (empty($equipamentosDoTipo)) continue; ?>
                                <optgroup label="<?= $textoTipo ?>">
                                    <?php foreach ($equipamentosDoTipo as $equipamento): ?>
                                        <?php $naObra = in_array((int) $equipamento['id'], $idsNaObra, true); ?>
                                        <option
                                            value="<?= (int) $equipamento['id'] ?>"
                                            data-preco="<?= Formato::valor($equipamento['precoAtual']) ?>"
                                            <?= (string) $equipamento['id'] === $equipamentoAtual ? 'selected' : '' ?>
                                            <?= $naObra ? 'disabled' : '' ?>
                                        >
                                            <?= htmlspecialchars($equipamento['fabricante']) ?>
                                            <?= htmlspecialchars($equipamento['modelo']) ?>
                                            <?= $equipamento['potenciaW'] !== null ? '(' . number_format((int) $equipamento['potenciaW'], 0, ',', '.') . ' W)' : '' ?>
                                            — R$ <?= Formato::valor($equipamento['precoAtual']) ?>
                                            <?= $naObra ? '· já na obra' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                    </fieldset>

                    <fieldset class="fieldset">
                        <label
                            for="quantidade"
                            class="fieldset-legend"
                        >
                            Quantidade
                        </label>
                        <!-- min 1 e step 1: inteiro maior que zero (RN05) -->
                        <input
                            type="number"
                            id="quantidade"
                            name="quantidade"
                            required
                            min="1"
                            step="1"
                            placeholder="Ex.: 12"
                            value="<?= htmlspecialchars($campos['quantidade']) ?>"
                            class="input w-full tabular-nums"
                        >
                    </fieldset>

                    <fieldset class="fieldset">
                        <label
                            for="valorUnitario"
                            class="fieldset-legend"
                        >
                            Valor unitário
                        </label>
                        <!-- Sem "required": vazio, o controlador usa o preço do catálogo (RN07) -->
                        <label class="input w-full">
                            <span class="label">R$</span>
                            <input
                                type="text"
                                id="valorUnitario"
                                name="valorUnitario"
                                inputmode="decimal"
                                placeholder="Catálogo"
                                value="<?= htmlspecialchars($campos['valorUnitario']) ?>"
                                class="tabular-nums"
                            >
                        </label>
                    </fieldset>

                    <!-- pb-1: alinha o botão com a base dos campos -->
                    <div class="pb-1">
                        <button
                            type="submit"
                            class="btn btn-primary w-full"
                        >
                            <i data-lucide="plus" class="size-4"></i>
                            Adicionar
                        </button>
                    </div>
                </div>

                <p class="text-xs text-base-content/60">
                    O valor unitário começa com o preço atual do catálogo e pode ser alterado.
                    Depois de salvo, ele não muda se o preço do catálogo mudar.
                </p>
            </div>
        </form>

        <!-- UC09, passo 4 (RN07): ao escolher o equipamento, o valor unitário recebe o
             preço do catálogo, que está no data-preco da opção escolhida. -->
        <script>
            document.getElementById('equipamento_id').addEventListener('change', function () {
                // selectedOptions[0]: a <option> escolhida; dataset.preco: o seu data-preco.
                const opcao = this.selectedOptions[0];

                document.getElementById('valorUnitario').value = opcao ? (opcao.dataset.preco ?? '') : '';
            });
        </script>

    <?php endif; ?>

    <!-- ===== Lista dos equipamentos da obra ===== -->
    <?php if (empty($itens)): ?>

        <div class="rounded-box border border-dashed border-base-300 bg-base-100 p-8 text-center text-base-content/60">
            Nenhum equipamento registrado nesta obra.
        </div>

    <?php else: ?>

        <div class="overflow-x-auto">
            <div class="card w-full bg-base-100 card-xs shadow-sm">
                <div class="card-body">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Equipamento</th>
                                <th class="text-right">Qtd.</th>
                                <th class="text-right">Valor unitário</th>
                                <th class="text-right">Total</th>
                                <th class="text-right">Potência</th>
                                <th>Garantia</th>
                                <th class="w-px whitespace-nowrap">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($itens as $linha): ?>
                                <?php
                                // A linha que está sendo editada fica destacada.
                                $linhaEditada = $editando && (int) $linha['equipamento_id'] === (int) $item['equipamento_id'];
                                ?>
                                <tr class="<?= $linhaEditada ? 'bg-primary/10' : '' ?>">
                                    <!-- min-w-64: no celular, a coluna não fica espremida (a tabela rola para o lado) -->
                                    <td class="min-w-64">
                                        <div class="flex items-center gap-2">
                                            <span class="badge badge-soft badge-primary badge-sm whitespace-nowrap">
                                                <?= Equipamento::TIPOS[$linha['tipo']] ?>
                                            </span>
                                            <span class="font-medium"><?= htmlspecialchars($linha['modelo']) ?></span>
                                        </div>
                                        <div class="text-xs text-base-content/60">
                                            <?= htmlspecialchars($linha['fabricante']) ?>
                                            <?php if ($linha['potenciaW'] !== null): ?>
                                                · <?= number_format((int) $linha['potenciaW'], 0, ',', '.') ?> W
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="text-right tabular-nums"><?= (int) $linha['quantidade'] ?></td>
                                    <td class="text-right whitespace-nowrap tabular-nums">
                                        R$ <?= Formato::valor($linha['valorUnitario']) ?>
                                        <!-- RN07: se o catálogo mudou depois, mostra o preço de hoje como referência -->
                                        <?php if ((float) $linha['precoAtual'] !== (float) $linha['valorUnitario']): ?>
                                            <div class="text-xs text-base-content/50" title="Preço atual do catálogo">
                                                catálogo: R$ <?= Formato::valor($linha['precoAtual']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-right font-medium whitespace-nowrap tabular-nums">
                                        R$ <?= Formato::valor($linha['valorTotal']) ?>
                                    </td>
                                    <!-- Só os módulos entram no kWp da obra (RN08) -->
                                    <td class="text-right whitespace-nowrap tabular-nums">
                                        <?php if ($linha['potenciaTotalW'] === null): ?>
                                            <span class="text-base-content/40">—</span>
                                        <?php else: ?>
                                            <?= Formato::valor($linha['potenciaTotalW'] / 1000) ?>
                                            <?= $linha['tipo'] === 'modulo' ? 'kWp' : 'kW' ?>
                                        <?php endif; ?>
                                    </td>
                                    <!-- RN10: a garantia conta a partir da conclusão da obra -->
                                    <td class="whitespace-nowrap">
                                        <?php if ((int) $linha['garantiaAnos'] === 0): ?>
                                            <span class="text-base-content/50">Sem garantia</span>
                                        <?php elseif ($linha['fimGarantia'] !== null): ?>
                                            até <?= Formato::data($linha['fimGarantia']) ?>
                                            <div class="text-xs text-base-content/60"><?= (int) $linha['garantiaAnos'] ?> ano(s)</div>
                                        <?php else: ?>
                                            <?= (int) $linha['garantiaAnos'] ?> ano(s)
                                            <div class="text-xs text-base-content/60">a partir da conclusão</div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="whitespace-nowrap">
                                        <div class="flex gap-2">
                                            <a
                                                href="<?= $urlPagina ?>&equipamento=<?= (int) $linha['equipamento_id'] ?>"
                                                title="Editar quantidade e valor"
                                                aria-label="Editar <?= htmlspecialchars($linha['modelo']) ?>"
                                                class="btn btn-square btn-sm btn-ghost border-base-300 hover:border-primary hover:bg-primary/20"
                                            >
                                                <i data-lucide="pencil" class="size-4"></i>
                                            </a>

                                            <!-- Remover altera dados: formulário POST com confirmação (UC09, A1) -->
                                            <form
                                                method="post"
                                                action="index.php?pagina=obras&acao=removerEquipamento&id=<?= $id ?>&equipamento=<?= (int) $linha['equipamento_id'] ?>"
                                                data-confirmar="Remover <?= htmlspecialchars($linha['modelo']) ?> da obra nº <?= $id ?>? O equipamento continua no catálogo."
                                                onsubmit="return confirm(this.dataset.confirmar)"
                                            >
                                                <button
                                                    type="submit"
                                                    title="Remover da obra"
                                                    aria-label="Remover <?= htmlspecialchars($linha['modelo']) ?>"
                                                    class="btn btn-square btn-sm btn-ghost border-base-300 hover:border-error hover:bg-error/10 hover:text-error"
                                                >
                                                    <i data-lucide="trash-2" class="size-4"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <!-- tfoot: a linha de totais, no fim da tabela -->
                        <tfoot>
                            <tr>
                                <th>Total</th>
                                <th class="text-right tabular-nums"><?= (int) $unidades ?></th>
                                <th></th>
                                <th class="text-right whitespace-nowrap tabular-nums">R$ <?= Formato::valor($valorEquipamentos) ?></th>
                                <th class="text-right whitespace-nowrap tabular-nums"><?= Formato::valor($obra['potenciaKwp']) ?> kWp</th>
                                <th colspan="2"></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

    <?php endif; ?>
</div>
