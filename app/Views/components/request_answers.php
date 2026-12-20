<?php foreach (\App\Services\RequestFields::display($answerJson) as $answer): ?>
    <div class="client-request-detail is-full" style="overflow-wrap:anywhere">
        <dt><?= esc($answer['label']) ?></dt>
        <dd><?= nl2br(esc($answer['value'])) ?></dd>
    </div>
<?php endforeach ?>
