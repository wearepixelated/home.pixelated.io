<?php


/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2021-02-17 08:54:35
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/core/Model.php
 * @Project: home.pixelated.io
 * @Last Modified by:   Scott Alexander
 * @Last Modified time: 2026-07-29 07:32:18

------------------------------------------------------------------------------*/

namespace homeadmin\core;

/** @package homeadmin\core */
class Model
{
    const RULE_REQUIRED = 'required';
    const RULE_EMAIL = 'email';
    const RULE_MIN = 'min';
    const RULE_MAX = 'max';
    const RULE_MATCH = 'match';
    const RULE_UNIQUE = 'unique';

    public array $errors = [];


    /**
     * Load the data.
     *
     * An empty field becomes null, or the empty value of the property's type
     * when the property can not hold null ( so validation can report it rather
     * than the assignment throwing ).
     *
     * @param      <type>  $data   The data
     */
    public function loadData(array $data)
    {
        foreach ($data as $key => $value) {
            if (property_exists($this, $key)) {
                if( !is_array($value) ){
                    $value = ( strlen($value) > 0 ) ? $value : $this->emptyValueFor($key);
                }
                $this->{$key} = $value;
            }
        }
    }

    /**
     * What an empty form field should become for a property
     *
     * @param      string  $property  The property name
     *
     * @return     null|int|string  null if allowed, else the type's empty value
     */
    private function emptyValueFor(string $property): null|int|string
    {
        $type = ( new \ReflectionProperty($this, $property) )->getType();

        if ( !$type instanceof \ReflectionNamedType || $type->allowsNull() ) {
            return null;
        }

        return match ( $type->getName() ) {
            'int' => 0,
            'string' => '',
            default => null,
        };
    }

    /**
     * Set permitted table columns
     *
     * @return     array  permitted columns
     */
    public function attributes(): array
    {
        return [];
    }

    public function assigners(): array
    {
        return [];
    }

    public function labels(): array
    {
        return [];
    }

    public function getLabel($attribute): string
    {
        return $this->labels()[$attribute] ?? $attribute;
    }

    /**
     * Set the table column rules
     *
     * @return     array  Matching allowed
     */
    public function rules()
    {
        return [];
    }

    /**
     * Validate the inout
     *
     * @return     <type>  ( description_of_the_return_value )
     */
    public function validate()
    {
        foreach ($this->rules() as $attribute => $rules) {
            $value = $this->{$attribute};

            foreach ($rules as $rule) {
                $ruleName = $rule;
                if (!is_string($rule)) {
                    $ruleName = $rule[0];
                }
                if ($ruleName === self::RULE_REQUIRED && !$value) {
                    $this->addErrorByRule($attribute, self::RULE_REQUIRED);
                }
                if ($ruleName === self::RULE_EMAIL && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->addErrorByRule($attribute, self::RULE_EMAIL);
                }
                if ($ruleName === self::RULE_MIN && strlen($value) < $rule['min']) {
                    $this->addErrorByRule($attribute, self::RULE_MIN, ['min' => $rule['min']]);
                }
                if ($ruleName === self::RULE_MAX && strlen($value) > $rule['max']) {
                    $this->addErrorByRule($attribute, self::RULE_MAX, ['max' => $rule['max']]);
                }
                if ($ruleName === self::RULE_MATCH && $value !== $this->{$rule['match']}) {
                    $this->addErrorByRule($attribute, self::RULE_MATCH, ['match' => $rule['match']]);
                }
                if ($ruleName === self::RULE_UNIQUE) {
                    $className = $rule['class'];
                    $uniqueAttr = $rule['attribute'] ?? $attribute;
                    $tableName = $className::tableName();
                    $db = Application::$app->db;
                    $statement = $db->prepare("SELECT * FROM $tableName WHERE $uniqueAttr = :$uniqueAttr");
                    $statement->bindValue(":$uniqueAttr", $value);
                    $statement->execute();
                    $record = $statement->fetchObject();
                    if ($record) {
                        $this->addErrorByRule($attribute, self::RULE_UNIQUE);
                    }
                }
            }
        }
        return empty($this->errors);
    }

    public function errorMessages()
    {
        return [
            self::RULE_REQUIRED => 'This field is required',
            self::RULE_EMAIL => 'This field must be valid email address',
            self::RULE_MIN => 'Min length of this field must be {min}',
            self::RULE_MAX => 'Max length of this field must be {max}',
            self::RULE_MATCH => 'This field must be the same as {match}',
            self::RULE_UNIQUE => 'Record with with this {field} already exists',
        ];
    }

    public function errorMessage($rule)
    {
        return $this->errorMessages()[$rule];
    }

    protected function addErrorByRule(string $attribute, string $rule, $params = [])
    {
        $params['field'] ??= $attribute;
        $errorMessage = $this->errorMessage($rule);
        foreach ($params as $key => $value) {
            $errorMessage = str_replace("{{$key}}", $value, $errorMessage);
        }
        $this->errors[$attribute][] = $errorMessage;
    }

    public function addError(string $attribute, string $message)
    {
        $this->errors[$attribute][] = $message;
    }

    public function hasError($attribute)
    {
        return $this->errors[$attribute] ?? false;

    }

    public function getErrorClass($attribute)
    {
        return( isset($this->errors[$attribute]) ) ? 'invalid' : '';
    }

    public function getError($attribute)
    {
        if( isset($this->errors[$attribute]) ){ ?>
            <p class="err"><?= $this->errors[$attribute][0]; ?></p>
        <?php }
    }

    public function getErrors()
    {
        return $this->errors ?? false;

    }

    public function getFirstError($attribute = null)
    {
        if( $attribute ){
            $errors = $this->errors[$attribute] ?? [];
            return $errors[0] ?? '';
        }
        return false;
    }
}