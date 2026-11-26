<?php

/** @var app\gii\generators\tsmodel\Generator $generator */
/** @var string $className */
/** @var string $tableName */
/** @var array $properties */
/** @var array $columns */
/** @var array $expands */
/** @var string $baseRoute */
/** @var string $endpoint */
$kebabEndpoint = strtolower(preg_replace('/(?<!^)[A-Z]/', '-$0', $endpoint));
?>
import { ModeloBase } from "@base/interfaces/models/modelo-base.model";
import { ModelColumnsType } from "@base/interfaces/models/types/model-columns.type";

export class <?= $className ?> extends ModeloBase {
<?php foreach ($properties as $property): ?>
  <?= $property['name'] ?><?= $property['optional'] ? '?' : '' ?>: <?= $property['type'] ?>;
<?php endforeach; ?>

  //#region STATICS DEFAULT PARA CRUDS
  static CLASS_NAME = "<?= $className ?>";
  static BASE_ROUTE = "<?= $baseRoute ?>";

  static ENDPOINTS = {
    DEFAULT: "<?= $kebabEndpoint ?>"
  };

  static COLUMNS: ModelColumnsType[] = [
<?php foreach ($columns as $index => $column): ?>
    {
      key: "<?= $column['key'] ?>",
      title: "<?= $column['title'] ?>",
<?php if (isset($column['type'])): ?>
      type: "<?= $column['type'] ?>",
<?php endif; ?>
    }<?= $index < count($columns) - 1 ? ',' : '' ?>

<?php endforeach; ?>
  ];

  static EXPAND = {
<?php foreach ($expands as $expand): ?>
    <?= $expand ?>: "",
<?php endforeach; ?>
    DEFAULT: ""
  };

  static fromJson(data: Partial<<?= $className ?>>) {
    return new <?= $className ?>(data);
  }

  static fromJsonList(data: Partial<<?= $className ?>>[]) {
    return data.map((_data) => new <?= $className ?>(_data));
  }
  //#endregion

  constructor(data: Partial<<?= $className ?>> = {}) {
    super();
    Object.assign(this, data);
  }
}
