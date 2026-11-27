<?php 

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2021-02-15 21:30:48
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/core/form/BaseField.php
 * @Project: home.pixelated.io
 * @Last Modified by:   Scott Alexander
 * @Last Modified time: 2021-07-07 11:19:41

------------------------------------------------------------------------------*/

namespace homeadmin\core\form;


use homeadmin\core\Model;


abstract class BaseField
{

    public Model $model;
    public string $attribute;
    public string $type;

    /**
     * Field constructor.
     *
     * @param \homeadmin\core\Model $model
     * @param string          $attribute
     */
    public function __construct(Model $model, string $attribute)
    {
        $this->model = $model;
        $this->attribute = $attribute;
    }


    /**
     * Returns a string representation of the object.
     *
     * @return     string  String representation of the object.
     */
    public function __toString()
    {
        $error = $this->model->getFirstError($this->attribute);

        return sprintf('<div class="field">
                <label class="lbl">%s</label>
                %s%s
            </div>',
            $this->model->getLabel($this->attribute),
            $this->renderInput(),
            $error ? '<p class="err">' . $error . '</p>' : ''
        );
    }

    abstract public function renderInput();
}