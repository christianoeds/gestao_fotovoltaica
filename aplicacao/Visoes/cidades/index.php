<?php
/**
 * Visão da listagem de cidades.
 *
 * Variáveis recebidas do CidadeControlador::index():
 *   $cidades  lista de cidades; cada uma com 'id', 'nome' e 'uf'
 *   $busca    texto do filtro pelo nome ('' quando não há filtro)
 */

/** @var array $cidades */
/** @var string $busca */

$filtrando = $busca !== '';
?>
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-slate-600">
        <?= count($cidades) ?> cidade(s) <?= $filtrando ? 'encontrada(s)' : 'cadastrada(s)' ?>
    </p>

    <div class="flex flex-wrap items-center gap-2">
        <!-- Filtro: formulário GET, a busca vai na URL (?pagina=cidades&busca=...) -->
        <form method="get" action="index.php" role="search" class="flex items-center gap-2">
            <!-- O GET troca toda a URL pelos campos do formulário; sem este campo, perderia o pagina=cidades. -->
            <input type="hidden" name="pagina" value="cidades">

            <div class="relative">
                <i data-lucide="search" class="pointer-events-none absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-slate-400"></i>
                <input
                    type="text"
                    name="busca"
                    value="<?= htmlspecialchars($busca) ?>"
                    placeholder="Buscar pelo nome"
                    aria-label="Buscar cidade pelo nome"
                    class="w-48 rounded-md border border-slate-300 bg-white py-2 pl-8 pr-8 text-sm focus:border-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-200"
                >
                <?php if ($filtrando): ?>
                    <a
                        href="index.php?pagina=cidades"
                        title="Limpar filtro"
                        aria-label="Limpar filtro"
                        class="absolute right-1.5 top-1/2 -translate-y-1/2 rounded p-0.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                    >
                        <i data-lucide="x" class="size-4"></i>
                    </a>
                <?php endif; ?>
            </div>

            <button
                type="submit"
                class="inline-flex items-center gap-2 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
            >
                <i data-lucide="filter" class="size-4"></i>
                Filtrar
            </button>
        </form>

        <a
            href="index.php?pagina=cidades&acao=criar"
            class="inline-flex items-center gap-2 rounded-md border border-amber-400 bg-amber-400 px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-amber-300"
        >
            <i data-lucide="plus" class="size-4"></i>
            Nova cidade
        </a>
    </div>
</div>

<?php if (empty($cidades)): ?>

    <div class="rounded-lg border border-dashed border-slate-300 bg-white p-8 text-center text-slate-500">
        <?php if ($filtrando): ?>
            Nenhuma cidade encontrada para "<?= htmlspecialchars($busca) ?>".
        <?php else: ?>
            Nenhuma cidade cadastrada.
        <?php endif; ?>
    </div>

<?php else: ?>

    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="w-px whitespace-nowrap px-4 py-3 text-right font-semibold">#</th>
                    <th class="px-4 py-3 font-semibold">Nome</th>
                    <th class="w-20 px-4 py-3 font-semibold">UF</th>
                    <th class="w-px whitespace-nowrap px-4 py-3 text-right font-semibold">Ações</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($cidades as $cidade): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 text-right tabular-nums text-slate-500"><?= (int) $cidade['id'] ?></td>
                        <td class="px-4 py-3 text-slate-900"><?= htmlspecialchars($cidade['nome']) ?></td>
                        <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($cidade['uf']) ?></td>
                        <td class="px-4 py-2">
                            <div class="flex justify-end gap-2">
                                <a
                                    href="index.php?pagina=cidades&acao=editar&id=<?= (int) $cidade['id'] ?>"
                                    title="Editar"
                                    aria-label="Editar <?= htmlspecialchars($cidade['nome']) ?>"
                                    class="inline-flex size-8 items-center justify-center rounded-md border border-slate-200 text-slate-600 hover:border-amber-400 hover:bg-amber-100 hover:text-slate-900"
                                >
                                    <i data-lucide="pencil" class="size-4"></i>
                                </a>

                                <!-- Excluir altera dados: é um formulário POST, não um link.
                                     Antes de enviar, o navegador pede confirmação com o texto do data-confirmar. -->
                                <form
                                    method="post"
                                    action="index.php?pagina=cidades&acao=excluir&id=<?= (int) $cidade['id'] ?>"
                                    data-confirmar="Excluir a cidade <?= htmlspecialchars($cidade['nome'] . '/' . $cidade['uf']) ?>?"
                                    onsubmit="return confirm(this.dataset.confirmar)"
                                >
                                    <button
                                        type="submit"
                                        title="Excluir"
                                        aria-label="Excluir <?= htmlspecialchars($cidade['nome']) ?>"
                                        class="inline-flex size-8 items-center justify-center rounded-md border border-slate-200 text-slate-600 hover:border-red-400 hover:bg-red-50 hover:text-red-700"
                                    >
                                        <i data-lucide="trash-2" class="size-4"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php endif; ?>
