<?php

namespace app\gii\generators\tsmodel;

use Yii;
use yii\db\Schema;
use yii\gii\CodeFile;
use yii\gii\generators\model\Generator as ModelGenerator;
use yii\helpers\Inflector;

/**
 * Genera modelos TypeScript (patrón ModeloBase) a partir del esquema de la base de datos.
 */
class Generator extends ModelGenerator {
  /**
   * @var string alias o ruta donde se escriben los archivos .model.ts
   */
  public $outputPath = '@frontModels';
  /**
   * @var string prefijo de la ruta de los endpoints, por ejemplo "/v1"
   */
  public $baseRoutePrefix = '/v1';
  /**
   * @var string columnas a omitir, separadas por coma
   */
  public $excludeColumns = 'id, creado, modificado, eliminado';
  /**
   * @var bool si es true todos los campos se marcan como opcionales
   */
  public $allOptional = true;
  /**
   * @var string tablas a omitir, separadas por coma
   */
  public $excludeTables = 'Migration';

  /**
   * {@inheritdoc}
   */
  public function getName() {
    return 'Modelos TypeScript';
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription() {
    return 'Genera clases TypeScript que extienden ModeloBase a partir de las tablas de la base de datos.';
  }

  /**
   * {@inheritdoc}
   */
  public function rules() {
    return [
      [['db', 'tableName', 'outputPath'], 'required'],
      [['db', 'tableName', 'outputPath', 'baseRoutePrefix', 'excludeColumns', 'excludeTables'], 'string'],
      [['allOptional'], 'boolean'],
      [['tableName'], 'match', 'pattern' => '/^([\w ]+\.)?([\w\* ]+)$/', 'message' => 'Only word characters, and optionally spaces, an asterisk and/or a dot are allowed.'],
      [['db'], 'validateDb'],
      [['tableName'], 'validateTableName'],
      [['template'], 'required', 'message' => 'A code template must be selected.'],
      [['template'], 'validateTemplate'],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function attributeLabels() {
    return array_merge(parent::attributeLabels(), [
      'outputPath' => 'Ruta de salida',
      'baseRoutePrefix' => 'Prefijo de endpoints',
      'excludeColumns' => 'Columnas a omitir',
      'excludeTables' => 'Tablas a omitir',
      'allOptional' => 'Todos los campos opcionales',
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function hints() {
    return array_merge(parent::hints(), [
      'outputPath' => 'Alias o ruta absoluta donde se guardan los archivos, por ejemplo <code>@frontModels</code>.',
      'baseRoutePrefix' => 'Prefijo usado en <code>ENDPOINTS.DEFAULT</code>, por ejemplo <code>/v1</code>.',
      'excludeColumns' => 'Lista separada por coma de columnas que no deben emitirse (por ejemplo las heredadas de <code>ModeloBase</code>).',
      'excludeTables' => 'Lista separada por coma de tablas que no deben generar archivo (por ejemplo <code>Migration</code>).',
      'allOptional' => 'Si está marcado, todos los campos se generan con <code>?</code>.',
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function stickyAttributes() {
    return array_merge(parent::stickyAttributes(), [
      'outputPath',
      'baseRoutePrefix',
      'excludeColumns',
      'excludeTables',
      'allOptional',
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function requiredTemplates() {
    return ['model.ts.php'];
  }

  /**
   * {@inheritdoc}
   */
  public function generate() {
    $files = [];
    $relations = $this->generateRelations();
    $relationsByTable = $this->indexRelations($relations);
    $db = $this->getDbConnection();

    $excludeTables = $this->excludeTablesList();
    foreach ($this->getTableNames() as $tableName) {
      $className = $this->generateClassName($tableName);
      if (in_array($className, $excludeTables, true) || in_array($tableName, $excludeTables, true)) {
        continue;
      }
      $tableSchema = $db->getTableSchema($tableName);
      if ($tableSchema === null) {
        continue;
      }
      $tableRelations = isset($relationsByTable[$tableName]) ? $relationsByTable[$tableName] : [];
      $route = lcfirst($className);

      $params = [
        'tableName' => $tableName,
        'className' => $className,
        'tableSchema' => $tableSchema,
        'properties' => $this->generateTsProperties($tableSchema),
        'columns' => $this->generateTsColumns($tableSchema),
        'expands' => $this->generateExpands($tableRelations),
        'baseRoute' => '/' . $route,
        'endpoint' => rtrim($this->baseRoutePrefix, '/') . '/' . $route . '.json',
      ];

      $files[] = new CodeFile(
        Yii::getAlias($this->outputPath) . '/' . $className . '.model.ts',
        $this->render('model.ts.php', $params)
      );
    }

    return $files;
  }

  /**
   * Indexa las relaciones por nombre completo y por nombre simple de tabla.
   * @param array $relations
   * @return array
   */
  protected function indexRelations($relations) {
    $indexed = [];
    foreach ($relations as $fullName => $relation) {
      $indexed[$fullName] = $relation;
      if (($pos = strrpos($fullName, '.')) !== false) {
        $base = substr($fullName, $pos + 1);
        if (!isset($indexed[$base])) {
          $indexed[$base] = $relation;
        }
      }
    }

    return $indexed;
  }

  /**
   * Genera la lista de propiedades TypeScript.
   * @param \yii\db\TableSchema $table
   * @return array
   */
  protected function generateTsProperties($table) {
    $exclude = $this->excludeColumnsList();
    $properties = [];
    foreach ($table->columns as $column) {
      if (in_array($column->name, $exclude, true)) {
        continue;
      }
      $properties[] = [
        'name' => $column->name,
        'type' => $this->tsType($column),
        'optional' => $this->allOptional || $column->allowNull,
      ];
    }

    return $properties;
  }

  /**
   * Genera las columnas para el static COLUMNS.
   * @param \yii\db\TableSchema $table
   * @return array
   */
  protected function generateTsColumns($table) {
    $labels = $this->generateLabels($table);
    $exclude = $this->excludeColumnsList();
    $columns = [];
    foreach ($table->columns as $column) {
      if (in_array($column->name, $exclude, true)) {
        continue;
      }
      $item = [
        'key' => $column->name,
        'title' => isset($labels[$column->name]) ? $labels[$column->name] : $column->name,
      ];
      $type = $this->columnDisplayType($column);
      if ($type !== null) {
        $item['type'] = $type;
      }
      $columns[] = $item;
    }

    return $columns;
  }

  /**
   * Genera el nombre de una relación sin el sufijo numérico que Yii agrega
   * cuando el modelo base ya tiene una propiedad/columna con ese nombre.
   * @param array $relations
   * @param \yii\db\TableSchema $table
   * @param string $key
   * @param bool $multiple
   * @return string
   */
  protected function generateRelationName($relations, $table, $key, $multiple) {
    if (!empty($key) && strcasecmp($key, 'id') !== 0) {
      if (substr_compare($key, 'id', -2, 2, true) === 0) {
        $key = rtrim(substr($key, 0, -2), '_');
      } elseif (substr_compare($key, 'id_', 0, 3, true) === 0) {
        $key = ltrim(substr($key, 3), '_');
      } elseif (strcasecmp(substr($key, 0, 2), 'id') === 0 && ctype_upper(substr($key, 2, 1))) {
        $key = lcfirst(substr($key, 2));
      }
    }
    if ($multiple) {
      $key = Inflector::pluralize($key);
    }
    $name = $rawName = Inflector::id2camel($key, '_');
    $i = 0;
    while (isset($relations[$table->fullName][$name])) {
      $name = $rawName . ($i++);
    }

    return $name;
  }

  /**
   * Genera las claves del static EXPAND a partir de las relaciones.
   * @param array $relations
   * @return array
   */
  protected function generateExpands($relations) {
    return array_keys($relations);
  }

  /**
   * Mapea el tipo de columna de la base de datos al tipo TypeScript.
   * @param \yii\db\ColumnSchema $column
   * @return string
   */
  protected function tsType($column) {
    switch ($column->type) {
      case Schema::TYPE_SMALLINT:
      case Schema::TYPE_INTEGER:
      case Schema::TYPE_BIGINT:
      case Schema::TYPE_TINYINT:
      case Schema::TYPE_FLOAT:
      case Schema::TYPE_DOUBLE:
      case Schema::TYPE_DECIMAL:
      case Schema::TYPE_MONEY:
        return 'number';
      case Schema::TYPE_BOOLEAN:
        return 'boolean';
      case Schema::TYPE_JSON:
        return 'Record<string, unknown>';
      default:
        return 'string';
    }
  }

  /**
   * Determina el tipo de presentación para COLUMNS.
   * @param \yii\db\ColumnSchema $column
   * @return string|null
   */
  protected function columnDisplayType($column) {
    switch ($column->type) {
      case Schema::TYPE_BOOLEAN:
        return 'boolean';
      case Schema::TYPE_DATE:
      case Schema::TYPE_TIME:
      case Schema::TYPE_DATETIME:
      case Schema::TYPE_TIMESTAMP:
        return 'date';
      case Schema::TYPE_DECIMAL:
      case Schema::TYPE_MONEY:
        return $this->looksLikeMoney($column->name) ? 'currency' : null;
      default:
        return null;
    }
  }

  /**
   * Heurística para marcar columnas numéricas como moneda.
   * @param string $name
   * @return bool
   */
  protected function looksLikeMoney($name) {
    return (bool) preg_match('/valor|avaluo|importe|monto|costo|precio|saldo|sueldo/i', $name);
  }

  /**
   * @return array columnas a omitir
   */
  protected function excludeColumnsList() {
    return array_values(array_filter(array_map('trim', explode(',', (string) $this->excludeColumns)), function ($name) {
      return $name !== '';
    }));
  }

  /**
   * @return array tablas a omitir
   */
  protected function excludeTablesList() {
    return array_values(array_filter(array_map('trim', explode(',', (string) $this->excludeTables)), function ($name) {
      return $name !== '';
    }));
  }
}
