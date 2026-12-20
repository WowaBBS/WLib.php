<?
NameSpace WLib\UnitTest\Expect\Array;
  Use \WLib\UnitTest\Compare\T_Diff As TCompareDiff;
  Use \WLib\UnitTest\Compare\T_Root As TCompareRoot;

  $Loader->Load_Type('/UnitTest/Expect');

Class T_ArrayContains Extends \WLib\UnitTest\T_Expect
{
  Const Type ='Array';
  Const Name ='ArrayContains';
  Const Names=['ArrayContains'];

  Var $Value=Null;

  Function __Construct(Array $Args=[])
  {
    $this->Value=$Args['Value']?? Null;
  }

  Static Function Create(Array $Args):\WLib\UnitTest\T_Expect
  {
    Return New Self(['Value'=>$Args[0]?? Null]);
  }

  Function Match($Actual, String $Path, TCompareRoot $Root):TCompareDiff
  {
    If(!Is_Array($Actual))
      Return $this->_Fail($Path, $Actual, 'expected an array, got '.GetType($Actual));
    If(!In_Array($this->Value, $Actual, True))
      Return $this->_Fail($Path, $Actual, ['does not contain value ', $this->Value]);
    Return $this->_Pass();
  }

  Function Describe():Array { Return ['array contains ', $this->Value]; }

  Function ToArray():Array { Return [Self::Name, $this->Value]; }
}
