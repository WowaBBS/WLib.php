<?
NameSpace WLib\UnitTest\Expect\Logic;
  Use \WLib\UnitTest\Compare\T_Diff As TCompareDiff;
  Use \WLib\UnitTest\Compare\T_Root As TCompareRoot;

  $Loader->Load_Type('/UnitTest/Expect');

Class T_Not Extends \WLib\UnitTest\T_Expect
{
  Const Type ='Logic';
  Const Name ='Not';
  Const Names=['Not'];

  Var $Expect=Null;

  Function __Construct(Array $Args=[])
  {
    $Expect=$Args['Expect']?? Null;
    If(!($Expect InstanceOf \WLib\UnitTest\T_Expect))
      Throw New \InvalidArgumentException('Expectation object required');
    $this->Expect=$Expect;
  }

  Static Function Create(Array $Args):\WLib\UnitTest\T_Expect
  {
    $Spec=$Args[0]?? Throw New \InvalidArgumentException('Not requires an expectation');
    Return New Self(['Expect'=>\WLib\UnitTest\T_Expect::FromArray($Spec)]);
  }

  Function Match($Actual, String $Path, TCompareRoot $Root):TCompareDiff
  {
    $Diff=$this->Expect->Match($Actual, $Path, $Root);
    If($Diff->State===True)
      Return $this->_Fail($Path, $Actual, 'matches a forbidden expectation',
        ['Expectation'=>$this->Expect->Describe()]);
    Return $this->_Pass();
  }

  Function Describe():Array
  {
    Return Array_Merge(['not ('], $this->Expect->Describe(), [')']);
  }

  Function ToArray():Array
  {
    Return [Self::Name, $this->Expect->ToArray()];
  }
}
