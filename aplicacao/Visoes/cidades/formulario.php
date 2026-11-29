<?php
/**
 * Visão do formulário de cidade (cadastrar e editar).
 *
 * Variáveis recebidas do CidadeControlador:
 *   $cidade  dados para preencher os campos: 'nome' e 'uf'
 *            (vazio ao cadastrar; ao editar, também terá o 'id')
 *   $erro    mensagem de erro para mostrar acima do formulário, ou null
 *
 * Componentes do daisyUI usados: alert, card, fieldset, input, select e btn.
 */

/** @var array $cidade */
/** @var string|null $erro */

// Sem id: é uma cidade nova (ação "salvar").
// Com id: é uma cidade existente (ação "atualizar").
$editando = !empty($cidade['id']);
$destino  = $editando
    ? 'index.php?pagina=cidades&acao=atualizar&id=' . (int) $cidade['id']
    : 'index.php?pagina=cidades&acao=salvar';
?>
<div class="max-w-xl">

    <?php if (!empty($erro)): ?>
        <!-- alert-soft alert-error: fundo vermelho clarinho, igual ao aviso do layout -->
        <div
            role="alert"
            class="alert alert-soft alert-error mb-4"
        >
            <i data-lucide="circle-alert" class="size-4 shrink-0"></i>
            <span><?= htmlspecialchars($erro) ?></span>
        </div>
    <?php endif; ?>

    <!-- card: caixa branca arredondada com sombra; o card-body dá o espaço interno -->
    <form
        method="post"
        action="<?= $destino ?>"
        class="card bg-base-100 shadow-sm"
    >
        <div class="card-body gap-4">

            <!-- fieldset: agrupa o título do campo (fieldset-legend) e o campo -->
            <fieldset class="fieldset">
                <label
                    for="nome"
                    class="fieldset-legend"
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
                    value="<?= htmlspecialchars($cidade['nome'] ?? '') ?>"
                    class="input w-full"
                >
            </fieldset>

            <fieldset class="fieldset">
                <label
                    for="uf"
                    class="fieldset-legend"
                >
                    UF
                </label>
                <select
                    id="uf"
                    name="uf"
                    required
                    class="select w-32"
                >
                    <option value="">Selecione</option>
                    <?php foreach (Cidade::UFS as $sigla): ?>
                        <option value="<?= $sigla ?>" <?= ($cidade['uf'] ?? '') === $sigla ? 'selected' : '' ?>>
                            <?= $sigla ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </fieldset>

            <!-- card-actions: a linha dos botões, separada dos campos por uma borda -->
            <div class="card-actions mt-2 items-center border-t border-base-300 pt-5">
                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    <i data-lucide="save" class="size-4"></i>
                    Salvar
                </button>
                <!-- btn-ghost: botão sem fundo, que só fica cinza ao passar o mouse -->
                <a
                    href="index.php?pagina=cidades"
                    class="btn btn-ghost"
                >
                    Cancelar
                </a>
            </div>
        </div>
    </form>
</div>
