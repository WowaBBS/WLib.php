<?
NameSpace WLib\UnitTest\Expect\Value;
  Use \WLib\UnitTest\Compare\T_Diff As TCompareDiff;
  Use \WLib\UnitTest\Compare\T_Root As TCompareRoot;

  $Loader->Load_Type('/UnitTest/Expect');

Class T_Predicate Extends \WLib\UnitTest\T_Expect
{
  Const Type ='Value';
  Const Name ='Predicate';
  Const Names=['Predicate'];

  Var $Predicate=Null;
  Var $Description='';

  Function __Construct(Array $Args=[])
  {
    $Predicate=$Args['Predicate']?? Null;
    If(!Is_Callable($Predicate))
      Throw New \InvalidArgumentException('Predicate must be callable');
    $this->Predicate=$Predicate;
    $this->Description=(String)($Args['Description']?? '');
    If($this->Description==='')
      Throw New \InvalidArgumentException('Predicate description is required');
  }

  Static Function Create(Array $Args):\WLib\UnitTest\T_Expect
  {
    Return New Self([
      'Predicate'  =>$Args[0]?? Null,
      'Description'=>$Args[1]?? '',
    ]);
  }

  Function Match($Actual, String $Path, TCompareRoot $Root):TCompareDiff
  {
    If(($this->Predicate)($Actual))
      Return $this->_Pass();
    Return $this->_Fail($Path, $Actual, 'predicate failed: '.$this->Description);
  }

  Function Describe():Array { Return [$this->Description]; }

  Function ToArray():Array
  {
    Throw New \LogicException('Predicate expectation cannot be exported');
  }
}
