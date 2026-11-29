<?php
/**
 * Visão do formulário de fabricante (cadastrar e editar).
 *
 * Variáveis recebidas do FabricanteControlador:
 *   $fabricante  dados para preencher os campos: 'nome' e 'paisOrigem'
 *                (vazio ao cadastrar; ao editar, também terá o 'id')
 *   $erro        mensagem de erro para mostrar acima do formulário, ou null
 */

/** @var array $fabricante */
/** @var string|null $erro */

// Sem id: é um fabricante novo (ação "salvar").
// Com id: é um fabricante existente (ação "atualizar").
$editando = !empty($fabricante['id']);
$destino  = $editando
    ? 'index.php?pagina=fabricantes&acao=atualizar&id=' . (int) $fabricante['id']
    : 'index.php?pagina=fabricantes&acao=salvar';
?>
<div class="max-w-xl">

    <?php if (!empty($erro)): ?>
        <div class="mb-4 flex items-start gap-2 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <i data-lucide="circle-alert" class="mt-0.5 size-4 shrink-0"></i>
            <span><?= htmlspecialchars($erro) ?></span>
        </div>
    <?php endif; ?>

    <form
        method="post"
        action="<?= $destino ?>"
        class="space-y-5 rounded-lg border border-slate-200 bg-white p-6 shadow-sm"
    >

        <div>
            <label
                for="nome"
                class="mb-1 block text-sm font-medium text-slate-700"
            >
                Nome
            </label>
            <input
                type="text"
                id="nome"
                name="nome"
                required
                maxlength="60"
                autofocus
                value="<?= htmlspecialchars($fabricante['nome'] ?? '') ?>"
                class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-200"
            >
        </div>

        <div>
            <label
                for="paisOrigem"
                class="mb-1 block text-sm font-medium text-slate-700"
            >
                País de origem
            </label>
            <input
                type="text"
                id="paisOrigem"
                name="paisOrigem"
                required
                maxlength="60"
                value="<?= htmlspecialchars($fabricante['paisOrigem'] ?? '') ?>"
                class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-200"
            >
        </div>

        <div class="flex items-center gap-3 border-t border-slate-100 pt-5">
            <button
                type="submit"
                class="inline-flex items-center gap-2 rounded-md bg-amber-400 px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-amber-300"
            >
                <i data-lucide="save" class="size-4"></i>
                Salvar
            </button>
            <a
                href="index.php?pagina=fabricantes"
                class="rounded-md px-4 py-2 text-sm text-slate-600 hover:bg-slate-100"
            >
                Cancelar
            </a>
        </div>
    </form>
</div>
