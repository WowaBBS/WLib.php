<?
NameSpace WLib\UnitTest\Expect\Compare;
  Use \WLib\UnitTest\Compare\T_Diff As TCompareDiff;
  Use \WLib\UnitTest\Compare\T_Root As TCompareRoot;

  $Loader->Load_Type('/UnitTest/Expect');

Class T_GreaterOrEqual Extends \WLib\UnitTest\T_Expect
{
  Const Type ='Compare';
  Const Name ='>=';
  Const Names=['>=', 'GreaterOrEqual'];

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
    If($Actual >= $this->Value)
      Return $this->_Pass();
    Return $this->_Fail($Path, $Actual, ['must be >= ', $this->Value]);
  }

  Function Describe():Array { Return ['>= ', $this->Value]; }

  Function ToArray():Array { Return [Self::Name, $this->Value]; }
}
