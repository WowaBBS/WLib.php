<?
NameSpace WLib\UnitTest\Compare;
  $Loader->Load_Type('/UnitTest/Compare');

//****************************************************************
// Arrays: key sets must match, then every value is compared with the
// comparer the root gives for its key (ByField) or for its type (ByType).

Class T_Array Extends \WLib\UnitTest\T_Compare
{
  Function __Construct(Array $Args=[]) {}

  Function _Diff($Expected, $Actual, String $Path, Array &$Seen, T_Root $Root)
  {
    If(!Is_Array($Expected) || !Is_Array($Actual))
      Return $this->_MakeDiff($Path, $Expected, $Actual,
        'type '.GetType($Expected).' vs '.GetType($Actual));

    $KeysE=Array_Keys($Expected);
    $KeysA=Array_Keys($Actual);
    $Missing=Array_Merge(
      Array_Map(Fn($k)=>'-'.$k, Array_Diff($KeysE, $KeysA)),
      Array_Map(Fn($k)=>'+'.$k, Array_Diff($KeysA, $KeysE)),
    );
    If($Missing)
      Return $this->_MakeDiff($Path, $Expected, $Actual,
        'different keys: '.Implode(', ', $Missing));

    ForEach($Expected As $k=>$v)
    {
      $Sub=$Path===''? (String)$k : $Path.'.'.$k;
      $Diff=$this->_CompareValue($v, $Actual[$k], (String)$k, $Sub, $Seen, $Root);
      If($Diff!==Null)
        Return $Diff;
    }
    Return Null;
  }

  Protected Function _CompareValue($Expected, $Actual, String $Key, String $Path, Array &$Seen, T_Root $Root)
  {
    $Cmp=$Root->ByField($Key, $Path)?? $Root->ByType($Root->TypeName($Expected));
    Return $Cmp->_Diff($Expected, $Actual, $Path, $Seen, $Root);
  }
}
