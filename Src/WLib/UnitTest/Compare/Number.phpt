<?
NameSpace WLib\UnitTest\Compare;
  $Loader->Load_Type('/UnitTest/Compare');

//****************************************************************
// Numbers (Int and Float). Delta and Strict are fields of this comparer:
//
//   T_Compare::Number(['Delta'=>1e-6])
//   T_Compare::Number(['Strict'=>False])   // 1 == '1'

Class T_Number Extends \WLib\UnitTest\T_Compare
{
  Var $Strict =True;
  Var $Delta  =Null;

  Function __Construct(Array $Args=[])
  {
    $this->Strict =$Args['Strict' ]?? $this->Strict ;
    $this->Delta  =$Args['Delta'  ]?? $this->Delta  ;
  }

  Function _Diff($Expected, $Actual, String $Path, Array &$Seen, T_Root $Root)
  {
    If(!Is_Numeric($Expected) || !Is_Numeric($Actual))
      Return $this->_MakeDiff($Path, $Expected, $Actual,
        'number expected, got '.GetType($Expected).' and '.GetType($Actual));

    $E=(Float)$Expected;
    $A=(Float)$Actual;

    If(Is_Nan($E) && Is_Nan($A))
      Return Null;
    If(Is_Infinite($E) || Is_Infinite($A))
      Return $E===$A? Null:$this->_MakeDiff($Path, $Expected, $Actual, 'infinity mismatch');

    If($this->Delta!==Null)
    {
      If(Abs($E-$A)<=$this->Delta)
        Return Null;
      Return $this->_MakeDiff($Path, $Expected, $Actual, 'delta '.$this->Delta.' exceeded');
    }

    If($this->Strict && GetType($Expected)!==GetType($Actual))
      Return $this->_MakeDiff($Path, $Expected, $Actual,
        'type '.GetType($Expected).' vs '.GetType($Actual));

    Return $Expected==$Actual? Null:$this->_MakeDiff($Path, $Expected, $Actual, 'numbers differ');
  }
}
