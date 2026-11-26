<?php

use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var yii\widgets\ActiveForm $form */
/** @var app\gii\generators\tsmodel\Generator $generator */

echo $form->field($generator, 'db');
echo $form->field($generator, 'tableName')->textInput([
  'autocomplete' => 'off',
  'data' => [
    'table-prefix' => $generator->getTablePrefix(),
    'action' => Url::to(['default/action', 'id' => 'tsmodel', 'name' => 'GenerateClassName']),
  ],
]);
echo $form->field($generator, 'outputPath');
echo $form->field($generator, 'baseRoutePrefix');
echo $form->field($generator, 'excludeColumns');
echo $form->field($generator, 'excludeTables');
echo $form->field($generator, 'allOptional')->checkbox();
