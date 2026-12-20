<?php
declare(strict_types=1);
namespace Forge\Security;
final class Validator {
    public function validate(array $data,array $rules): array {
        $errors=[];
        foreach($rules as $field=>$ruleSet) {
            $value=$data[$field]??null;
            foreach((array)$ruleSet as $rule) {
                [$name,$arg]=array_pad(explode(':',$rule,2),2,null);
                $bad=match($name){
                    'required'=>($value===null||$value===''),
                    'email'=>($value!==null&&$value!==''&&!filter_var($value,FILTER_VALIDATE_EMAIL)),
                    'integer'=>($value!==null&&$value!==''&&filter_var($value,FILTER_VALIDATE_INT)===false),
                    'max'=>($value!==null&&strlen((string)$value)>(int)$arg),
                    'min'=>($value!==null&&strlen((string)$value)<(int)$arg),
                    'in'=>($value!==null&&!in_array((string)$value,explode(',',$arg??''),true)),
                    default=>false
                };
                if($bad){$errors[$field][]="Validation failed: {$name}";break;}
            }
        }
        return $errors;
    }
}
