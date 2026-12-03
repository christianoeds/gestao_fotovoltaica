<?php
/**
 * Visão do andamento da obra (UC08): datas de protocolo, aprovação e conclusão.
 *
 * Variáveis recebidas do ObraControlador (pelo renderizarAndamento()):
 *   $obra   a obra como está no banco (Obra::buscar()): 'id', 'cliente', 'engenheiro',
 *           'cidade', 'uf', 'concessionaria', 'numeroUc', 'dataContrato', 'dataPrevista',
 *           as três datas do andamento, 'diasHomologacao', 'atrasada' (1 ou 0) e 'diasAtraso'
 *   $datas  valores dos três campos de data ('dataProtocolo', 'dataAprovacao' e
 *           'dataConclusao'): os do banco, ou os digitados quando volta com erro;
 *           '' = ainda não aconteceu
 *   $erro   mensagem de erro para mostrar acima do formulário, ou null
 *
 * O resumo do topo (etapas, aviso de atraso, tempo de homologação) usa sempre $obra,
 * ou seja, o que está GRAVADO. Os campos usam $datas, para não perder o que foi digitado.
 *
 * Componentes do daisyUI usados: alert, card, steps, fieldset, input e btn.
 */

/** @var array $obra */
/** @var array $datas */
/** @var string|null $erro */

$id = (int) $obra['id'];

// Limites dos campos de data, no formato do <input type="date"> (AAAA-MM-DD):
//   min = data do contrato (RN06: nada do andamento vem antes do contrato);
//   max = hoje (o andamento registra o que JÁ aconteceu).
// O navegador não deixa escolher fora desses limites; o controlador confere de novo.
$minimo = $obra['dataContrato'];
$hoje   = date('Y-m-d');

// As 4 etapas da obra, na ordem, para o componente "steps" do daisyUI.
// Cada etapa: nome => data em que aconteceu (null = ainda não aconteceu).
// (No foreach, o nome vai em $etapa, e não em $titulo: $titulo é o título da página,
// que o layout mostra depois desta visão; se fosse trocado aqui, o cabeçalho mudaria.)
$etapas = [
    'Contrato'  => $obra['dataContrato'],
    'Protocolo' => $obra['dataProtocolo'],
    'Aprovação' => $obra['dataAprovacao'],
    'Conclusão' => $obra['dataConclusao'],
];
?>
<div class="max-w-3xl">

    <?php if (!empty($erro)): ?>
        <div
            role="alert"
            class="alert alert-soft alert-error mb-4"
        >
            <i data-lucide="circle-alert" class="size-4 shrink-0"></i>
            <span><?= htmlspecialchars($erro) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($obra['atrasada']): ?>
        <!-- RN11: não concluída e a data prevista já passou (calculado pelo modelo) -->
        <div
            role="alert"
            class="alert alert-soft alert-warning mb-4"
        >
            <i data-lucide="clock-alert" class="size-4 shrink-0"></i>
            <span>
                <strong>Obra atrasada.</strong>
                A conclusão estava prevista para <?= Formato::data($obra['dataPrevista']) ?>,
                há <?= (int) $obra['diasAtraso'] ?> dia(s).
            </span>
        </div>
    <?php endif; ?>

    <!-- ===== Resumo da obra ===== -->
    <div class="card mb-4 bg-base-100 shadow-sm">
        <div class="card-body gap-5">

            <!-- Quem e onde: dl/dt/dd é a lista HTML de "nome: valor" -->
            <dl class="grid gap-4 text-sm sm:grid-cols-3">
                <div>
                    <dt class="text-base-content/60">Cliente</dt>
                    <dd class="font-medium"><?= htmlspecialchars($obra['cliente']) ?></dd>
                </div>
                <div>
                    <dt class="text-base-content/60">Engenheiro</dt>
                    <dd class="font-medium"><?= htmlspecialchars($obra['engenheiro']) ?></dd>
                </div>
                <div>
                    <dt class="text-base-content/60">Local</dt>
                    <dd class="font-medium">
                        <?= htmlspecialchars($obra['cidade']) ?>/<?= htmlspecialchars($obra['uf']) ?>
                        <span class="font-normal text-base-content/60">
                            · <?= htmlspecialchars($obra['concessionaria']) ?>, UC <?= htmlspecialchars($obra['numeroUc']) ?>
                        </span>
                    </dd>
                </div>
            </dl>

            <!-- steps do daisyUI: uma linha de etapas ligadas por traços.
                 step-primary pinta a etapa (e o traço até ela) com a cor principal:
                 aqui, as etapas que já aconteceram. No celular (steps-vertical),
                 uma embaixo da outra; a partir de "sm", lado a lado (sm:steps-horizontal). -->
            <ul class="steps steps-vertical sm:steps-horizontal w-full">
                <?php foreach ($etapas as $etapa => $data): ?>
                    <li class="step <?= $data !== null ? 'step-primary' : '' ?>">
                        <span class="text-sm">
                            <span class="font-medium"><?= $etapa ?></span>
                            <!-- block no "sm": a data vai para a linha de baixo, embaixo do título -->
                            <span class="text-base-content/60 tabular-nums sm:block">
                                <?= $data !== null ? Formato::data($data) : 'pendente' ?>
                            </span>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>

            <!-- Prazo e, se já houve aprovação, o tempo de homologação (RN09) -->
            <div class="flex flex-wrap gap-x-8 gap-y-2 border-t border-base-300 pt-4 text-sm">
                <div class="flex items-center gap-2">
                    <i data-lucide="calendar-clock" class="size-4 text-base-content/60"></i>
                    <span class="text-base-content/60">Conclusão prevista:</span>
                    <span class="font-medium tabular-nums"><?= Formato::data($obra['dataPrevista']) ?></span>
                </div>

                <?php if ($obra['diasHomologacao'] !== null): ?>
                    <div class="flex items-center gap-2">
                        <i data-lucide="stamp" class="size-4 text-base-content/60"></i>
                        <span class="text-base-content/60">Homologação:</span>
                        <span class="font-medium tabular-nums"><?= (int) $obra['diasHomologacao'] ?> dia(s)</span>
                        <span class="text-base-content/60">do protocolo à aprovação</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ===== Formulário das datas ===== -->
    <form
        method="post"
        action="index.php?pagina=obras&acao=salvarAndamento&id=<?= $id ?>"
        class="card bg-base-100 shadow-sm"
    >
        <div class="card-body gap-4">

            <p class="text-sm text-base-content/70">
                Preencha as datas que já aconteceram. Deixe em branco o que ainda não aconteceu.
            </p>

            <!-- As três datas lado a lado a partir da tela "sm".
                 type="date": calendário do navegador; o value usa o formato do banco (AAAA-MM-DD).
                 Sem "required": todas podem ficar vazias (o banco grava NULL). -->
            <div class="grid gap-4 sm:grid-cols-3">
                <fieldset class="fieldset">
                    <label
                        for="dataProtocolo"
                        class="fieldset-legend"
                    >
                        Protocolo
                    </label>
                    <input
                        type="date"
                        id="dataProtocolo"
                        name="dataProtocolo"
                        min="<?= $minimo ?>"
                        max="<?= $hoje ?>"
                        value="<?= htmlspecialchars($datas['dataProtocolo']) ?>"
                        class="input w-full"
                    >
                    <p class="label whitespace-normal">Pedido de homologação feito na concessionária.</p>
                </fieldset>

                <fieldset class="fieldset">
                    <label
                        for="dataAprovacao"
                        class="fieldset-legend"
                    >
                        Aprovação
                    </label>
                    <input
                        type="date"
                        id="dataAprovacao"
                        name="dataAprovacao"
                        min="<?= $minimo ?>"
                        max="<?= $hoje ?>"
                        value="<?= htmlspecialchars($datas['dataAprovacao']) ?>"
                        class="input w-full"
                    >
                    <!-- RN06 -->
                    <p class="label whitespace-normal">Só com a data de protocolo, e não antes dela.</p>
                </fieldset>

                <fieldset class="fieldset">
                    <label
                        for="dataConclusao"
                        class="fieldset-legend"
                    >
                        Conclusão
                    </label>
                    <input
                        type="date"
                        id="dataConclusao"
                        name="dataConclusao"
                        min="<?= $minimo ?>"
                        max="<?= $hoje ?>"
                        value="<?= htmlspecialchars($datas['dataConclusao']) ?>"
                        class="input w-full"
                    >
                    <!-- RN10 -->
                    <p class="label whitespace-normal">Instalação terminada. A garantia dos equipamentos conta a partir dela.</p>
                </fieldset>
            </div>

            <div class="card-actions mt-2 items-center border-t border-base-300 pt-5">
                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    <i data-lucide="save" class="size-4"></i>
                    Salvar andamento
                </button>
                <!-- Volta para os detalhes da obra, de onde o andamento foi aberto (UC08, passo 1) -->
                <a
                    href="index.php?pagina=obras&acao=detalhes&id=<?= $id ?>"
                    class="btn btn-ghost"
                >
                    Cancelar
                </a>
            </div>
        </div>
    </form>
</div>
