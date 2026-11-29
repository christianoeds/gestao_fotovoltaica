<?php
/**
 * Visão do formulário de concessionária (cadastrar e editar).
 *
 * Variáveis recebidas do ConcessionariaControlador:
 *   $concessionaria  dados para preencher os campos: 'nome', 'sigla' e 'uf'
 *                    (vazio ao cadastrar; ao editar, também terá o 'id')
 *   $erro            mensagem de erro para mostrar acima do formulário, ou null
 *
 * Componentes do daisyUI usados: alert, card, fieldset, input, select e btn.
 */

/** @var array $concessionaria */
/** @var string|null $erro */

// Sem id: é uma concessionária nova (ação "salvar").
// Com id: é uma concessionária existente (ação "atualizar").
$editando = !empty($concessionaria['id']);
$destino  = $editando
    ? 'index.php?pagina=concessionarias&acao=atualizar&id=' . (int) $concessionaria['id']
    : 'index.php?pagina=concessionarias&acao=salvar';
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
                <!-- maxlength 100: o tamanho da coluna nome (VARCHAR(100)) -->
                <input
                    type="text"
                    id="nome"
                    name="nome"
                    required
                    maxlength="100"
                    autofocus
                    placeholder="Ex.: Cemig Distribuição"
                    value="<?= htmlspecialchars($concessionaria['nome'] ?? '') ?>"
                    class="input w-full"
                >
            </fieldset>

            <!-- Sigla e UF lado a lado: os dois campos são curtos -->
            <div class="flex flex-wrap gap-4">
                <fieldset class="fieldset">
                    <label
                        for="sigla"
                        class="fieldset-legend"
                    >
                        Sigla
                    </label>
                    <!-- uppercase: mostra o que é digitado em maiúsculas. É só visual;
                         quem grava em maiúsculas de verdade é o controlador (mb_strtoupper).
                         placeholder:normal-case: o texto de exemplo ("Ex.: ...") não vira maiúsculo. -->
                    <input
                        type="text"
                        id="sigla"
                        name="sigla"
                        required
                        maxlength="20"
                        placeholder="Ex.: CEMIG-D"
                        value="<?= htmlspecialchars($concessionaria['sigla'] ?? '') ?>"
                        class="input w-48 uppercase placeholder:normal-case"
                    >
                    <!-- label do daisyUI: texto de ajuda, menor e mais claro, abaixo do campo -->
                    <p class="label">Única: duas concessionárias não podem ter a mesma.</p>
                </fieldset>

                <fieldset class="fieldset">
                    <label
                        for="uf"
                        class="fieldset-legend"
                    >
                        UF
                    </label>
                    <!-- A mesma lista de UFs do formulário de cidades (e da validação do controlador) -->
                    <select
                        id="uf"
                        name="uf"
                        required
                        class="select w-32"
                    >
                        <option value="">Selecione</option>
                        <?php foreach (Cidade::UFS as $siglaUf): ?>
                            <option value="<?= $siglaUf ?>" <?= ($concessionaria['uf'] ?? '') === $siglaUf ? 'selected' : '' ?>>
                                <?= $siglaUf ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </fieldset>
            </div>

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
                    href="index.php?pagina=concessionarias"
                    class="btn btn-ghost"
                >
                    Cancelar
                </a>
            </div>
        </div>
    </form>
</div>
