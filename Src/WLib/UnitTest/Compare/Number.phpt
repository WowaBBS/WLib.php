<?
NameSpace WLib\UnitTest\Compare;
  $Loader->Load_Type('/UnitTest/Compare');

//****************************************************************
// Numbers (Int and Float). Delta and Strict are fields of this comparer:
//
//   T_Compare::Number(['Delta'=>1e-6])
//   T_Compare::Number(['Strict'=>False])   // 1 == '1'
//
// With Strict=True and Delta=Null an actual Int/Float pair is compared with
// T_Identity semantics: State True/Null/False, Warning for a loose type
// mismatch, and the float diagnostics. A numeric string is not a number for
// this mode; it is still handled as a numeric value by the general path.

Class T_Number Extends \WLib\UnitTest\T_Compare
{
  Var $Strict =True;
  Var $Delta  =Null;

  Function __Construct(Array $Args=[])
  {
    $this->Strict =$Args['Strict' ]?? $this->Strict ;
    $this->Delta  =$Args['Delta'  ]?? $this->Delta  ;
  }

  Static Function FloatDebug(Float $A, Float $B):Array
  {
    Return [
      'Bin'=>[Bin2Hex(Pack('d', $A)),
              Bin2Hex(Pack('d', $B))],
      'Fmt'=>[Number_Format($A, 20, '.', ''),
              Number_Format($B, 20, '.', '')],
    ];
  }

  Function _Diff($Expected, $Actual, String $Path, Array &$Seen, T_Root $Root):T_Diff
  {
    If(!Is_Numeric($Expected) || !Is_Numeric($Actual))
      Return T_Diff::Make($Path, $Expected, $Actual,
        'number expected, got '.GetType($Expected).' and '.GetType($Actual));

    If($this->Strict && $this->Delta===Null
      && (Is_Int($Expected)||Is_Float($Expected))
      && (Is_Int($Actual)  ||Is_Float($Actual)))
    {
      If($Expected===$Actual)
        Return T_Diff::Equal();
      $z=$Expected==$Actual;
      If(Is_Float($Expected) && Is_Nan($Expected) && Is_Nan($Actual))
        Return T_Diff::Equal();
      $Reason='UnKnown';
      $Debug=[];
      If(GetType($Expected)!==GetType($Actual))
      {
        $Reason='Type';
        $Debug=['values have different types'];
      }
      ElseIf(Is_Float($Expected) && (String)$Expected===(String)$Actual)
      {
        $Reason='Float/StrEquals';
        $Debug=Self::FloatDebug($Expected, $Actual);
      }
      Return T_Diff::Make($Path, $Expected, $Actual, $Reason, $z? Null:False, $Debug);
    }

    $E=(Float)$Expected;
    $A=(Float)$Actual;

    If(Is_Nan($E) && Is_Nan($A))
      Return T_Diff::Equal();
    If(Is_Infinite($E) || Is_Infinite($A))
      Return $E===$A? T_Diff::Equal():T_Diff::Make($Path, $Expected, $Actual, 'infinity mismatch');

    If($this->Delta!==Null)
    {
      If(Abs($E-$A)<=$this->Delta)
        Return T_Diff::Equal();
      Return T_Diff::Make($Path, $Expected, $Actual, 'delta '.$this->Delta.' exceeded');
    }

    If($this->Strict && GetType($Expected)!==GetType($Actual))
      Return T_Diff::Make($Path, $Expected, $Actual,
        'type '.GetType($Expected).' vs '.GetType($Actual));

    If($Expected==$Actual)
      Return T_Diff::Equal();
    $Debug=Is_Float($Expected) && (String)$Expected===(String)$Actual
      ? Self::FloatDebug($Expected, $Actual)
      : [];
    Return T_Diff::Make($Path, $Expected, $Actual, 'numbers differ', False, $Debug);
  }
}
