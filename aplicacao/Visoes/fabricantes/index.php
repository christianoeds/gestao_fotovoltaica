<?php
/**
 * Visão da listagem de fabricantes.
 *
 * Variáveis recebidas do FabricanteControlador::index():
 *   $fabricantes  lista de fabricantes; cada um com 'id', 'nome' e 'paisOrigem'
 *   $busca        texto do filtro pelo nome ('' quando não há filtro)
 */

/** @var array $fabricantes */
/** @var string $busca */

$filtrando = $busca !== '';
?>
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-slate-600">
        <?= count($fabricantes) ?> fabricante(s) <?= $filtrando ? 'encontrado(s)' : 'cadastrado(s)' ?>
    </p>

    <div class="flex flex-wrap items-center gap-2">
        <!-- Filtro: formulário GET, a busca vai na URL (?pagina=fabricantes&busca=...) -->
        <form method="get" action="index.php" role="search" class="flex items-center gap-2">
            <!-- O GET troca toda a URL pelos campos do formulário; sem este campo, perderia o pagina=fabricantes. -->
            <input type="hidden" name="pagina" value="fabricantes">

            <div class="relative">
                <i data-lucide="search" class="pointer-events-none absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-slate-400"></i>
                <input
                    type="text"
                    name="busca"
                    value="<?= htmlspecialchars($busca) ?>"
                    placeholder="Buscar pelo nome"
                    aria-label="Buscar fabricante pelo nome"
                    class="w-48 rounded-md border border-slate-300 bg-white py-2 pl-8 pr-8 text-sm focus:border-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-200"
                >
                <?php if ($filtrando): ?>
                    <a
                        href="index.php?pagina=fabricantes"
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
            href="index.php?pagina=fabricantes&acao=criar"
            class="inline-flex items-center gap-2 rounded-md border border-amber-400 bg-amber-400 px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-amber-300"
        >
            <i data-lucide="plus" class="size-4"></i>
            Novo fabricante
        </a>
    </div>
</div>

<?php if (empty($fabricantes)): ?>

    <div class="rounded-lg border border-dashed border-slate-300 bg-white p-8 text-center text-slate-500">
        <?php if ($filtrando): ?>
            Nenhum fabricante encontrado para "<?= htmlspecialchars($busca) ?>".
        <?php else: ?>
            Nenhum fabricante cadastrado.
        <?php endif; ?>
    </div>

<?php else: ?>

    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="w-px whitespace-nowrap px-4 py-3 text-right font-semibold">#</th>
                    <!-- Nome com metade da largura; o país fica com o resto do espaço.
                         whitespace-nowrap: o título "País de origem" não quebra em duas linhas. -->
                    <th class="w-1/2 px-4 py-3 font-semibold">Nome</th>
                    <th class="whitespace-nowrap px-4 py-3 font-semibold">País de origem</th>
                    <th class="w-px whitespace-nowrap px-4 py-3 text-right font-semibold">Ações</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($fabricantes as $fabricante): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 text-right tabular-nums text-slate-500"><?= (int) $fabricante['id'] ?></td>
                        <td class="px-4 py-3 text-slate-900"><?= htmlspecialchars($fabricante['nome']) ?></td>
                        <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($fabricante['paisOrigem']) ?></td>
                        <td class="px-4 py-2">
                            <div class="flex justify-end gap-2">
                                <a
                                    href="index.php?pagina=fabricantes&acao=editar&id=<?= (int) $fabricante['id'] ?>"
                                    title="Editar"
                                    aria-label="Editar <?= htmlspecialchars($fabricante['nome']) ?>"
                                    class="inline-flex size-8 items-center justify-center rounded-md border border-slate-200 text-slate-600 hover:border-amber-400 hover:bg-amber-100 hover:text-slate-900"
                                >
                                    <i data-lucide="pencil" class="size-4"></i>
                                </a>

                                <!-- Excluir altera dados: é um formulário POST, não um link.
                                     Antes de enviar, o navegador pede confirmação com o texto do data-confirmar. -->
                                <form
                                    method="post"
                                    action="index.php?pagina=fabricantes&acao=excluir&id=<?= (int) $fabricante['id'] ?>"
                                    data-confirmar="Excluir o fabricante <?= htmlspecialchars($fabricante['nome'] . '/' . $fabricante['paisOrigem']) ?>?"
                                    onsubmit="return confirm(this.dataset.confirmar)"
                                >
                                    <button
                                        type="submit"
                                        title="Excluir"
                                        aria-label="Excluir <?= htmlspecialchars($fabricante['nome']) ?>"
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
