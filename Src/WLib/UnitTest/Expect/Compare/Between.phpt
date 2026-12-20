<?
NameSpace WLib\UnitTest\Expect\Compare;
  Use \WLib\UnitTest\Compare\T_Diff As TCompareDiff;
  Use \WLib\UnitTest\Compare\T_Root As TCompareRoot;

  $Loader->Load_Type('/UnitTest/Expect');

Class T_Between Extends \WLib\UnitTest\T_Expect
{
  Const Type ='Compare';
  Const Name ='Between';
  Const Names=['Between'];

  Var $From=Null;
  Var $To  =Null;

  Function __Construct(Array $Args=[])
  {
    $this->From=$Args['From']?? Null;
    $this->To  =$Args['To'  ]?? Null;
    If($this->From > $this->To)
      Throw New \InvalidArgumentException('Between bounds are reversed');
  }

  Static Function Create(Array $Args):\WLib\UnitTest\T_Expect
  {
    Return New Self(['From'=>$Args[0]?? Null, 'To'=>$Args[1]?? Null]);
  }

  Function Match($Actual, String $Path, TCompareRoot $Root):TCompareDiff
  {
    If($Actual >= $this->From && $Actual <= $this->To)
      Return $this->_Pass();
    Return $this->_Fail($Path, $Actual, ['not between ', $this->From, ' and ', $this->To]);
  }

  Function Describe():Array { Return ['between ', $this->From, ' and ', $this->To]; }

  Function ToArray():Array { Return [Self::Name, $this->From, $this->To]; }
}
